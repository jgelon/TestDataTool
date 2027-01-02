/** Values of an object, by property name. */
export type ObjectValues = Record<string, unknown>;

export interface DataTypeProperty {
  id: number;
  name: string;
  display_name: string;
  storage_type: string;
  control_type: string;
  required: boolean;
  searchable: boolean;
  show_in_results: boolean;
  sortable: boolean;
  unique_value: boolean;
  masked: boolean;
  options: string[] | null;
  sort_order: number;
}

export interface DataType {
  id: number;
  name: string;
  display_name: string;
  description: string | null;
  is_active: boolean;
  properties?: DataTypeProperty[];
  created_at: string;
  updated_at: string;
}

/** An object with its values. Masked (`masked: true`) unless you claimed it. */
export interface DataObject {
  id: number;
  data_type_id: number;
  display_name: string;
  data: ObjectValues;
  masked: boolean;
  created_at: string;
  updated_at: string;
}

export interface DataObjectSummary {
  id: number;
  data_type_id: number;
  display_name: string;
  created_at: string;
}

export interface SearchResultValue {
  name: string;
  label: string;
  value: string | number | boolean | null;
}

export interface SearchResult {
  id: number;
  display_name: string;
  claimed: boolean;
  values: SearchResultValue[];
}

export interface PageMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface Page<T> {
  data: T[];
  meta: PageMeta;
}

/** What to create: the name shown in lists, and the values by property name. */
export interface NewObject {
  display_name: string;
  data?: ObjectValues;
}

export interface ImportItemResult {
  index: number;
  status: 'created' | 'failed' | string;
  [key: string]: unknown;
}

export interface ImportResult {
  total: number;
  created: number;
  failed: number;
  results: ImportItemResult[];
}

/** Identifies a data type: its numeric id or its name (for instance `person`). */
export type DataTypeRef = number | string;
