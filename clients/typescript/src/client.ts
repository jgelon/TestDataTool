import { CriteriaBuilder } from './criteria.js';
import { NoFreeObjectError, TestDataToolError } from './errors.js';
import { HttpClient, type TestDataToolOptions } from './http.js';
import type {
  DataObject,
  DataObjectSummary,
  DataType,
  DataTypeRef,
  ImportResult,
  NewObject,
  ObjectValues,
  Page,
  SearchResult,
} from './types.js';

/** An object you have claimed: its values are visible, and it stays yours until you release it. */
export class ClaimedObject {
  private released = false;

  constructor(
    private readonly objects: ObjectsApi,
    readonly object: DataObject,
  ) {}

  get id(): number {
    return this.object.id;
  }

  get displayName(): string {
    return this.object.display_name;
  }

  /** The values by property name. */
  get values(): ObjectValues {
    return this.object.data;
  }

  /** One value, typed by you: `claimed.get<string>('email')`. */
  get<T = unknown>(property: string): T {
    return this.object.data[property] as T;
  }

  /** Gives the object back so others can claim it. Safe to call twice. */
  async release(): Promise<void> {
    if (this.released) return;
    await this.objects.release(this.object.id);
    this.released = true;
  }
}

/** `tdt.search('person').where('country', 'NL').text('Avery').get()` */
export class SearchBuilder extends CriteriaBuilder<SearchBuilder> {
  private pageNumber = 1;

  constructor(
    private readonly client: TestDataTool,
    private readonly dataType: DataTypeRef,
  ) {
    super();
  }

  protected get self(): SearchBuilder {
    return this;
  }

  /** Also return objects somebody claimed (they are left out by default). */
  includeClaimed(include = true): SearchBuilder {
    this.criteria.claimedIncluded = include;
    return this;
  }

  /** Which page (15 results per page), starting at 1. */
  page(page: number): SearchBuilder {
    this.pageNumber = page;
    return this;
  }

  /** One page of results. Names and masked properties are masked, like in the web interface. */
  async get(): Promise<Page<SearchResult>> {
    const id = await this.client.dataTypes.resolveId(this.dataType);
    return this.client.http.get<Page<SearchResult>>('/search', { ...this.criteria.toQuery(id), page: this.pageNumber });
  }

  /** The first result, or null. */
  async first(): Promise<SearchResult | null> {
    return (await this.get()).data[0] ?? null;
  }

  /** The total number of matches. */
  async count(): Promise<number> {
    return (await this.get()).meta.total;
  }

  /** Every match, page after page. Stops after `maxPages` (default 100) as a safety. */
  async all(maxPages = 100): Promise<SearchResult[]> {
    const results: SearchResult[] = [];
    let page = this.pageNumber;

    for (let fetched = 0; fetched < maxPages; fetched++) {
      const current = await this.page(page).get();
      results.push(...current.data);
      if (current.meta.current_page >= current.meta.last_page) break;
      page = current.meta.current_page + 1;
    }

    return results;
  }
}

/** `tdt.claim('person').where('country', 'NL').testIds('TC-12').next()` */
export class ClaimBuilder extends CriteriaBuilder<ClaimBuilder> {
  private testIdsValue?: string;
  private reasonValue?: string;

  constructor(
    private readonly client: TestDataTool,
    private readonly dataType: DataTypeRef,
  ) {
    super();
  }

  protected get self(): ClaimBuilder {
    return this;
  }

  /** The test ids or names of your test, shown with the claim. */
  testIds(testIds: string): ClaimBuilder {
    this.testIdsValue = testIds;
    return this;
  }

  /** Why you claim it, shown with the claim. */
  reason(reason: string): ClaimBuilder {
    this.reasonValue = reason;
    return this;
  }

  /** Claims the first free object that matches. Throws NoFreeObjectError when there is none. */
  async next(): Promise<ClaimedObject> {
    const claimed = await this.tryNext();
    if (claimed === null) throw new NoFreeObjectError();
    return claimed;
  }

  /** Like `next()`, but returns null when nothing matches. */
  async tryNext(): Promise<ClaimedObject | null> {
    const id = await this.client.dataTypes.resolveId(this.dataType);
    const body = {
      ...this.criteria.toBody(id),
      ...(this.testIdsValue ? { test_ids: this.testIdsValue } : {}),
      ...(this.reasonValue ? { reason: this.reasonValue } : {}),
    };

    try {
      const response = await this.client.http.post<{ data: DataObject }>('/claims/next', body);
      return new ClaimedObject(this.client.objects, response.data);
    } catch (error) {
      if (error instanceof TestDataToolError && error.status === 404) return null;
      throw error;
    }
  }

  /**
   * Claims an object, runs your code with it, and always releases it afterwards, also when your code throws.
   *
   *     await tdt.claim('person').where('country', 'NL').use(async (person) => { ... });
   */
  async use<T>(action: (claimed: ClaimedObject) => Promise<T> | T): Promise<T> {
    const claimed = await this.next();
    let result: T;

    try {
      result = await action(claimed);
    } catch (error) {
      await claimed.release().catch(() => undefined);
      throw error;
    }

    await claimed.release();
    return result;
  }
}

export class DataTypesApi {
  private cache?: DataType[];

  constructor(private readonly http: HttpClient) {}

  /** All data types with their properties. */
  async list(): Promise<DataType[]> {
    const response = await this.http.get<{ data: DataType[] }>('/datatypes');
    this.cache = response.data;
    return response.data;
  }

  async get(id: number): Promise<DataType> {
    return (await this.http.get<{ data: DataType }>(`/datatypes/${id}`)).data;
  }

  /** The numeric id of a data type given by id or by name. The list is fetched once and remembered. */
  async resolveId(ref: DataTypeRef): Promise<number> {
    if (typeof ref === 'number') return ref;

    const find = (types: DataType[]) => types.find((type) => type.name === ref);
    const found = find(this.cache ?? (await this.list())) ?? find(await this.list());
    if (!found) throw new TestDataToolError(404, `There is no data type named "${ref}".`);

    return found.id;
  }
}

export class ObjectsApi {
  constructor(
    private readonly http: HttpClient,
    private readonly dataTypes: DataTypesApi,
  ) {}

  /** Objects without their values, newest first. */
  async list(options: { dataType?: DataTypeRef; perPage?: number; page?: number } = {}): Promise<Page<DataObjectSummary>> {
    const dataType = options.dataType === undefined ? undefined : await this.dataTypes.resolveId(options.dataType);
    return this.http.get<Page<DataObjectSummary>>('/dataobjects', { data_type: dataType, per_page: options.perPage, page: options.page });
  }

  /** One object. Its values are masked unless you claimed it (or may see them). */
  async get(id: number): Promise<DataObject> {
    return (await this.http.get<{ data: DataObject }>(`/dataobjects/${id}`)).data;
  }

  async create(dataType: DataTypeRef, object: NewObject): Promise<DataObject> {
    const data_type_id = await this.dataTypes.resolveId(dataType);
    return (await this.http.post<{ data: DataObject }>('/dataobjects', { data_type_id, ...object })).data;
  }

  async update(id: number, object: NewObject): Promise<DataObject> {
    return (await this.http.put<{ data: DataObject }>(`/dataobjects/${id}`, object)).data;
  }

  /** Creates many objects at once (up to 1000). Objects that are not valid are reported in `results`, the rest is created. */
  async import(dataType: DataTypeRef, objects: NewObject[]): Promise<ImportResult> {
    const data_type_id = await this.dataTypes.resolveId(dataType);
    const response = await this.http.post<ImportResult | { data: ImportResult }>('/dataobjects/import', { data_type_id, objects });
    return 'data' in response ? response.data : response;
  }

  /** Claims one specific object. Throws a TestDataToolError with `isConflict` when somebody has it. */
  async claim(id: number, options: { testIds?: string; reason?: string } = {}): Promise<ClaimedObject> {
    const response = await this.http.post<{ data: DataObject }>(`/dataobjects/${id}/claim`, {
      ...(options.testIds ? { test_ids: options.testIds } : {}),
      ...(options.reason ? { reason: options.reason } : {}),
    });
    return new ClaimedObject(this, response.data);
  }

  /** Releases a claim: yours, or anybody's with the right permission. */
  async release(id: number): Promise<void> {
    await this.http.delete(`/dataobjects/${id}/claim`);
  }
}

/**
 * The entry point. Give it the address and an API key, then chain:
 *
 *     const tdt = new TestDataTool({ url: 'https://tdt.example.com', apiKey: process.env.TDT_API_KEY! });
 *     const person = await tdt.claim('person').where('country', 'Netherlands').testIds('TC-12').next();
 *     ...
 *     await person.release();
 */
export class TestDataTool {
  /** @internal */
  readonly http: HttpClient;
  readonly dataTypes: DataTypesApi;
  readonly objects: ObjectsApi;

  constructor(options: TestDataToolOptions) {
    this.http = new HttpClient(options);
    this.dataTypes = new DataTypesApi(this.http);
    this.objects = new ObjectsApi(this.http, this.dataTypes);
  }

  /** Search the objects of a data type (by name or id). */
  search(dataType: DataTypeRef): SearchBuilder {
    return new SearchBuilder(this, dataType);
  }

  /** Claim an object of a data type (by name or id) for a test. */
  claim(dataType: DataTypeRef): ClaimBuilder {
    return new ClaimBuilder(this, dataType);
  }
}
