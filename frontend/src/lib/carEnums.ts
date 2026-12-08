import type { EnumOption } from '../types/api'

/** Mirrors the backend enums in `backend/app/Modules/Car/Models` (CarSize, CarColor, EngineType); keep both in step. */
export const carEnums: Record<'sizes' | 'colors' | 'engine_types', EnumOption[]> = {
  sizes: [
    { value: 'S', label: 'Small' },
    { value: 'M', label: 'Medium' },
    { value: 'L', label: 'Large' },
  ],
  /** NCIC vehicle colour codes (VCO). */
  colors: [
    { value: 'AME', label: 'Amethyst' },
    { value: 'BGE', label: 'Beige' },
    { value: 'BLK', label: 'Black' },
    { value: 'BLU', label: 'Blue' },
    { value: 'DBL', label: 'Dark blue' },
    { value: 'LBL', label: 'Light blue' },
    { value: 'BRO', label: 'Bronze' },
    { value: 'BRN', label: 'Brown' },
    { value: 'BUR', label: 'Burgundy' },
    { value: 'COP', label: 'Copper' },
    { value: 'CRM', label: 'Cream' },
    { value: 'GLD', label: 'Gold' },
    { value: 'GRY', label: 'Gray' },
    { value: 'GRN', label: 'Green' },
    { value: 'DGR', label: 'Dark green' },
    { value: 'LGR', label: 'Light green' },
    { value: 'MAR', label: 'Maroon' },
    { value: 'ONG', label: 'Orange' },
    { value: 'PNK', label: 'Pink' },
    { value: 'PLE', label: 'Purple' },
    { value: 'RED', label: 'Red' },
    { value: 'SIL', label: 'Silver' },
    { value: 'TAN', label: 'Tan' },
    { value: 'TEA', label: 'Teal' },
    { value: 'TRQ', label: 'Turquoise' },
    { value: 'WHI', label: 'White' },
    { value: 'YEL', label: 'Yellow' },
    { value: 'MUL', label: 'Multicolor' },
  ],
  engine_types: [
    { value: 'petrol', label: 'Petrol' },
    { value: 'diesel', label: 'Diesel' },
    { value: 'electric', label: 'Electric' },
    { value: 'hybrid', label: 'Hybrid' },
  ],
}
