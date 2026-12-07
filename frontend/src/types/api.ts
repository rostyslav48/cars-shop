export interface Paginated<T> {
  data: T[]
  links: {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
  }
  meta: {
    current_page: number
    from: number | null
    last_page: number
    per_page: number
    to: number | null
    total: number
  }
}

export interface IdName {
  id: number
  name: string
}

export interface EnumOption {
  value: string
  label: string
}

export interface Enums {
  sizes: EnumOption[]
  colors: EnumOption[]
  engine_types: EnumOption[]
}

export type Manufacturer = IdName

export interface Car {
  id: number
  name: string
  size: string
  color: string
  engine_type: string
  manufacturer: IdName
  dealers_count?: number
  min_price_cents?: number | null
  /** Units over all of the car's stock rows (list only). */
  stock_count?: number
}

export interface Dealer {
  id: number
  name: string
  city: string
  country: string
  employees_count: number
  cars_count?: number
  min_price_cents?: number | null
  /** Units over the stock rows matching the car filters (list only). */
  stock_count?: number
  manufacturers?: IdName[]
}

/** `manufacturer` is present in stock lists, absent in the `409` blocking rows. */
export type StockCar = Pick<Car, 'id' | 'name' | 'size' | 'color' | 'engine_type'> & { manufacturer?: IdName }

export interface Stock {
  id: number
  count: number
  price_cents: number
  car: StockCar
}

export interface BlockingGroup {
  dealer: IdName
  stock: Stock[]
}

export interface Locations {
  countries: string[]
  cities: string[]
}
