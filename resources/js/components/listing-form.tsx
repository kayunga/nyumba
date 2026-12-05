import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { Listing, ListingFormOptions } from '@/types';

type Props = ListingFormOptions & {
    listing?: Listing;
    form: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    submitLabel: string;
};

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function Field({
    label,
    error,
    hint,
    children,
}: {
    label: string;
    error?: string;
    hint?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

export default function ListingForm({
    listing,
    form,
    submitLabel,
    amenities,
    propertyTypes,
    cities,
}: Props) {
    const [coords, setCoords] = useState({
        latitude: listing?.latitude ?? '',
        longitude: listing?.longitude ?? '',
    });

    function useMyLocation() {
        navigator.geolocation?.getCurrentPosition((position) =>
            setCoords({
                latitude: position.coords.latitude.toFixed(6),
                longitude: position.coords.longitude.toFixed(6),
            }),
        );
    }

    return (
        <Form
            {...form}
            options={{ preserveScroll: true }}
            className="space-y-6"
        >
            {({ errors, processing }) => (
                <>
                    <Field label="Title" error={errors.title}>
                        <Input
                            name="title"
                            required
                            defaultValue={listing?.title}
                            placeholder="2-bedroom flat near UNZA"
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Property type"
                            error={errors.property_type}
                        >
                            <select
                                name="property_type"
                                required
                                defaultValue={listing?.property_type ?? ''}
                                className={selectClass}
                            >
                                <option value="" disabled>
                                    Select…
                                </option>
                                {propertyTypes.map((type) => (
                                    <option key={type.value} value={type.value}>
                                        {type.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label="Available from"
                            error={errors.available_from}
                        >
                            <Input
                                type="date"
                                name="available_from"
                                defaultValue={listing?.available_from ?? ''}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Monthly rent (ZMW)"
                            error={errors.rent_amount}
                        >
                            <Input
                                type="number"
                                name="rent_amount"
                                min={1}
                                required
                                inputMode="numeric"
                                defaultValue={listing?.rent_amount}
                            />
                        </Field>
                        <Field
                            label="Deposit (ZMW)"
                            error={errors.deposit_amount}
                        >
                            <Input
                                type="number"
                                name="deposit_amount"
                                min={0}
                                inputMode="numeric"
                                defaultValue={listing?.deposit_amount ?? ''}
                            />
                        </Field>
                        <Field label="Bedrooms" error={errors.bedrooms}>
                            <Input
                                type="number"
                                name="bedrooms"
                                min={0}
                                required
                                defaultValue={listing?.bedrooms ?? 1}
                            />
                        </Field>
                        <Field label="Bathrooms" error={errors.bathrooms}>
                            <Input
                                type="number"
                                name="bathrooms"
                                min={0}
                                required
                                defaultValue={listing?.bathrooms ?? 1}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="City" error={errors.city}>
                            <select
                                name="city"
                                required
                                defaultValue={listing?.city ?? ''}
                                className={selectClass}
                            >
                                <option value="" disabled>
                                    Select…
                                </option>
                                {cities.map((city) => (
                                    <option key={city} value={city}>
                                        {city}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label="Neighbourhood"
                            error={errors.neighbourhood}
                        >
                            <Input
                                name="neighbourhood"
                                required
                                defaultValue={listing?.neighbourhood}
                                placeholder="Kabulonga"
                            />
                        </Field>
                    </div>

                    <Field
                        label="Street / landmark (optional)"
                        error={errors.address_line}
                        hint="Shown to tenants only after they verify their phone."
                    >
                        <Input
                            name="address_line"
                            defaultValue={listing?.address_line ?? ''}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                        <Field label="Latitude" error={errors.latitude}>
                            <Input
                                name="latitude"
                                value={coords.latitude}
                                onChange={(e) =>
                                    setCoords({
                                        ...coords,
                                        latitude: e.target.value,
                                    })
                                }
                                inputMode="decimal"
                            />
                        </Field>
                        <Field label="Longitude" error={errors.longitude}>
                            <Input
                                name="longitude"
                                value={coords.longitude}
                                onChange={(e) =>
                                    setCoords({
                                        ...coords,
                                        longitude: e.target.value,
                                    })
                                }
                                inputMode="decimal"
                            />
                        </Field>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={useMyLocation}
                        >
                            Use my location
                        </Button>
                    </div>

                    <Field label="Description" error={errors.description}>
                        <textarea
                            name="description"
                            required
                            rows={5}
                            defaultValue={listing?.description}
                            placeholder="Describe the property, house rules, nearby places…"
                            className={`${selectClass} h-auto py-2`}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Gender preference"
                            error={errors.gender_preference}
                        >
                            <select
                                name="gender_preference"
                                defaultValue={
                                    listing?.gender_preference ?? 'any'
                                }
                                className={selectClass}
                            >
                                <option value="any">Any</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </Field>
                        <Field
                            label="Distance to campus (optional)"
                            error={errors.campus_note}
                        >
                            <Input
                                name="campus_note"
                                defaultValue={listing?.campus_note ?? ''}
                                placeholder="10 min walk to UNZA"
                            />
                        </Field>
                    </div>

                    <div className="flex flex-wrap gap-6">
                        {(
                            [
                                [
                                    'is_furnished',
                                    'Furnished',
                                    listing?.is_furnished,
                                ],
                                [
                                    'utilities_included',
                                    'Utilities included',
                                    listing?.utilities_included,
                                ],
                            ] as const
                        ).map(([name, label, checked]) => (
                            <label
                                key={name}
                                className="flex items-center gap-2 text-sm"
                            >
                                <input type="hidden" name={name} value="0" />
                                <input
                                    type="checkbox"
                                    name={name}
                                    value="1"
                                    defaultChecked={checked}
                                />
                                {label}
                            </label>
                        ))}
                    </div>

                    <fieldset className="grid gap-2">
                        <Label>Amenities</Label>
                        <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            {amenities.map((amenity) => (
                                <label
                                    key={amenity.id}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        name="amenities[]"
                                        value={amenity.id}
                                        defaultChecked={listing?.amenity_ids?.includes(
                                            amenity.id,
                                        )}
                                    />
                                    {amenity.name}
                                </label>
                            ))}
                        </div>
                    </fieldset>

                    <Button
                        type="submit"
                        disabled={processing}
                        data-test="save-listing-button"
                    >
                        {processing && <Spinner />}
                        {processing ? 'Saving...' : submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
