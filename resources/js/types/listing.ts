export type ListingStatus =
    | 'draft'
    | 'unverified'
    | 'pending_verification'
    | 'verified'
    | 'rejected'
    | 'expired'
    | 'rented';

export type ListingPhoto = {
    id: number;
    url: string;
    thumbnail_url: string;
};

export type Listing = {
    id: number;
    title: string;
    slug: string;
    description: string;
    property_type: string;
    status: ListingStatus;
    status_label: string;
    rent_amount: number;
    deposit_amount: number | null;
    currency: string;
    bedrooms: number;
    bathrooms: number;
    is_furnished: boolean;
    utilities_included: boolean;
    gender_preference: string | null;
    campus_note: string | null;
    city: string;
    neighbourhood: string;
    address_line: string | null;
    latitude: string | null;
    longitude: string | null;
    available_from: string | null;
    published_at: string | null;
    views_count: number;
    photos_count?: number;
    cover_url?: string | null;
    photos?: ListingPhoto[];
    amenity_ids?: number[];
};

/** Tenant-facing listing shape returned by PublicListingResource. */
export type PublicListing = Omit<Listing, 'status' | 'status_label'> & {
    property_type_label: string;
    is_verified: boolean;
    latitude: number | null;
    longitude: number | null;
    amenities?: string[];
};

export type AmenityOption = { id: number; name: string };
export type PropertyTypeOption = { value: string; label: string };

export type ListingFormOptions = {
    amenities: AmenityOption[];
    propertyTypes: PropertyTypeOption[];
    cities: string[];
};

export type ListingFilters = {
    q?: string;
    city?: string;
    min_price?: number;
    max_price?: number;
    bedrooms?: number;
    property_type?: string;
    verified?: boolean;
    sort?: string;
};
