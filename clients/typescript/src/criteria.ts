/** A date as `YYYY-MM-DD`, from a string that already is one or from a Date (its UTC day). */
export type DateLike = string | Date;

export function toDate(value: DateLike): string {
  return value instanceof Date ? value.toISOString().slice(0, 10) : value;
}

interface Range {
  from?: string;
  to?: string;
}

/** What a search or a claim looks for: a text, filters on properties, date ranges. Shared by both builders. */
export class Criteria {
  term?: string;
  readonly filters = new Map<string, string[]>();
  readonly ranges = new Map<string, Range>();
  claimedIncluded = false;

  /** The JSON body of `POST /claims/next`. */
  toBody(dataTypeId: number): Record<string, unknown> {
    const body: Record<string, unknown> = { data_type: dataTypeId };
    if (this.term) body.q = this.term;
    if (this.filters.size) body.filters = Object.fromEntries(this.filters);
    if (this.ranges.size) body.ranges = Object.fromEntries(this.ranges);
    return body;
  }

  /** The query string of `GET /search`. */
  toQuery(dataTypeId: number): Record<string, string | number | string[]> {
    const query: Record<string, string | number | string[]> = { data_type: dataTypeId };
    if (this.term) query.q = this.term;
    for (const [name, values] of this.filters) query[`filters[${name}][]`] = values;
    for (const [name, range] of this.ranges) {
      if (range.from) query[`ranges[${name}][from]`] = range.from;
      if (range.to) query[`ranges[${name}][to]`] = range.to;
    }
    if (this.claimedIncluded) query.include_claimed = 1;
    return query;
  }
}

/** The fluent methods that search and claim have in common. `this` is returned so calls chain. */
export abstract class CriteriaBuilder<Self> {
  protected readonly criteria = new Criteria();

  protected abstract get self(): Self;

  /** Matches text in the searchable properties and the name. */
  text(term: string): Self {
    this.criteria.term = term.trim() || undefined;
    return this.self;
  }

  /** Only objects where the property has this value; several values mean "any of these". Calling it again for the same property adds values. */
  where(property: string, ...values: Array<string | number | boolean>): Self {
    const list = this.criteria.filters.get(property) ?? [];
    list.push(...values.map(String));
    this.criteria.filters.set(property, list);
    return this.self;
  }

  /** Only objects where a date property lies between two days, both included. Leave one side out (`undefined`) for "from" or "until". */
  between(property: string, from?: DateLike, to?: DateLike): Self {
    this.criteria.ranges.set(property, {
      ...(from === undefined ? {} : { from: toDate(from) }),
      ...(to === undefined ? {} : { to: toDate(to) }),
    });
    return this.self;
  }
}
