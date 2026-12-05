import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { Listing, ListingPhoto } from '@/types';

type Props = {
    photos: ListingPhoto[];
    uploadUrl: string;
    deleteUrl: (photoId: number) => string;
    remaining: number;
    error?: string;
};

type OptimisticUpload = {
    key: string;
    previewUrl: string;
};

export default function PhotoUploader({
    photos,
    uploadUrl,
    deleteUrl,
    remaining,
    error,
}: Props) {
    const input = useRef<HTMLInputElement>(null);
    const [uploading, setUploading] = useState(false);
    const [uploadProgress, setUploadProgress] = useState<number | null>(null);
    const [optimisticUploads, setOptimisticUploads] = useState<
        OptimisticUpload[]
    >([]);

    useEffect(() => {
        return () => {
            optimisticUploads.forEach((item) =>
                URL.revokeObjectURL(item.previewUrl),
            );
        };
    }, [optimisticUploads]);

    function upload(files: FileList | null) {
        if (!files || files.length === 0) {
            return;
        }

        const selectedFiles = Array.from(files);
        const previews = selectedFiles.map((file, index) => ({
            key: `${file.name}-${file.size}-${index}`,
            previewUrl: URL.createObjectURL(file),
        }));

        setOptimisticUploads(previews);

        router.post(
            uploadUrl,
            { photos: selectedFiles },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => {
                    setUploading(true);
                    setUploadProgress(null);
                },
                onProgress: (progress) => {
                    if (typeof progress?.percentage === 'number') {
                        setUploadProgress(Math.round(progress.percentage));
                    }
                },
                onFinish: () => {
                    setUploading(false);
                    setUploadProgress(null);
                    setOptimisticUploads([]);
                    if (input.current) {
                        input.current.value = '';
                    }
                },
            },
        );
    }

    function removePhoto(photoId: number) {
        router
            .optimistic((props: { listing?: Listing }) => {
                if (!props.listing) {
                    return;
                }

                return {
                    listing: {
                        ...props.listing,
                        photos: (props.listing.photos ?? []).filter(
                            (p) => p.id !== photoId,
                        ),
                    },
                };
            })
            .delete(deleteUrl(photoId), {
                preserveScroll: true,
                showProgress: false,
                onError: () =>
                    toast.error("Couldn't remove photo. Please try again."),
            });
    }

    return (
        <div className="space-y-3">
            <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                {photos.map((photo, index) => (
                    <div
                        key={photo.id}
                        className="group relative aspect-square overflow-hidden rounded-lg border"
                    >
                        <img
                            src={photo.thumbnail_url}
                            alt=""
                            loading="lazy"
                            className="size-full object-cover"
                        />
                        {index === 0 && (
                            <span className="absolute bottom-1 left-1 rounded bg-black/70 px-1.5 py-0.5 text-[10px] text-white">
                                Cover
                            </span>
                        )}
                        <button
                            type="button"
                            aria-label="Remove photo"
                            onClick={() => removePhoto(photo.id)}
                            className="absolute top-1 right-1 rounded-full bg-black/70 p-1 text-white transition-transform hover:bg-black active:scale-90"
                        >
                            <X className="size-3" />
                        </button>
                    </div>
                ))}

                {optimisticUploads.map((item) => (
                    <div
                        key={item.key}
                        className="relative aspect-square overflow-hidden rounded-lg border border-dashed"
                    >
                        <img
                            src={item.previewUrl}
                            alt=""
                            className="size-full object-cover opacity-50"
                        />
                        <div className="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-black/35 text-xs font-medium text-white">
                            <Spinner className="size-4" />
                            <span>
                                {uploadProgress !== null
                                    ? `${uploadProgress}%`
                                    : 'Uploading'}
                            </span>
                        </div>
                    </div>
                ))}
            </div>

            <input
                ref={input}
                type="file"
                multiple
                accept="image/jpeg,image/png,image/webp"
                className="hidden"
                onChange={(e) => upload(e.target.files)}
            />
            <Button
                type="button"
                variant="outline"
                disabled={uploading || remaining <= 0}
                onClick={() => input.current?.click()}
            >
                {uploading && <Spinner />}
                {uploading
                    ? uploadProgress !== null
                        ? `Uploading ${uploadProgress}%...`
                        : 'Uploading photos...'
                    : 'Add photos'}
            </Button>
            <p className="text-xs text-muted-foreground">
                JPG, PNG or WebP, up to 50 MB each. The first photo is the
                cover.
            </p>
            <InputError message={error} />
        </div>
    );
}
