export interface Pagination {
	page: number
	pages: number
	per_page: number
	count: number
	total: number
}

export interface ApiResponse<T> {
	status: string
	code: number
	message: string
	timestamp: string
	data: {
		pagination: Pagination
		results: T[]
	}
	errors: any | null
}

/**
 * When you fetch *one* mapping by ID, the API returns
 *   data: MappingItem
 * instead of pagination/results.
 */
export interface ApiSingleResponse<T> {
	status: string
	code: number
	message: string
	timestamp: string
	data: T
	errors: any | null
}

export interface TableColumn {
	field: string
	label: string
	sortable: boolean
}

export interface SelectOption {
	value: string | number
	label: string
}

export interface Domain {
	domain_id: string
	domain_name: string
	domain_url: string
	[key: string]: any
}

export interface SubjectCategory {
	domain_id: string
	domain_name: string
	subcat_id: number
	title: string
}

export interface Subject {
	domain_id: string
	domain_name: string
	subcat_id: number
	subcat_title: string
	sub_id: number
	title: string
	ntable: number | null
}

export interface Period {
	domain_id: string
	domain_name: string
	var_id: number
	var_title: string
	th_id: number
	th: string
}

export interface Unit {
	domain_id: string
	domain_name: string
	unit_id: number
	unit: string
}

export interface Variable {
	domain_id: string
	domain_name: string
	var_id: number
	title: string
	sub_id: number | null
	sub_name: string | null
	def: string | null
	notes: string | null
	vertical: number | null
	unit: string | null
	graph_id: number | null
	graph_name: string | null
}

export interface VerticalVariable {
	domain_id: string
	domain_name: string
	var_id: number
	var_title: string
	vervar_id: number
	vervar: string
	item_ver_id: number | null
	group_ver_id: number | null
	name_group_ver_id: string | null
}

export interface DerivedPeriod {
	domain_id: string
	domain_name: string
	var_id: number
	var_title: string
	turth_id: number
	turth: string
	group_turth_id: number | null
	name_group_turth: string | null
}

export interface DerivedVariable {
	domain_id: string
	domain_name: string
	var_id: number
	var_title: string
	turvar_id: number
	turvar: string
	group_turvar_id: number | null
	name_group_turvar: string | null
}

export interface DataItem {
	subject_id: number
	subject_label: string

	var_id: number
	var_label: string
	var_unit: string
	var_subject: string
	var_def: string
	var_decimal: number
	var_note: string

	turvar_id: number | null
	turvar_label: string | null

	vervar_id: number | null
	vervar_label: string | null
	labelvervar: string | null

	tahun_val: number
	tahun_label: string
	turtahun_val: number
	turtahun_label: string

	metadata_activity: string | null
	metadata_source: string | null

	data_value: number | null
}

export interface MappingItem {
	id: number
	id_itemkuesioner: number
	pertanyaan: string
	domain: string
	domain_name: string
	var: number
	var_title: string
	vervar: number | null
	turvar: number | null
	turvar_label: string | null
	tahun_id: number
	tahun_label: string | null
	turth_id: number
	turth_label: string | null
	scope_wilayah: string | number
	keterangan: string | null
	last_sync_at: string | null
}

export interface ItemKuesioner {
	id_itemkuesioner: number
	id_pertanyaan: string
	pertanyaan: string
}
