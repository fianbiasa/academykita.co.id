/**
 * Keadaan sementara untuk prop yang ditunda (deferred props).
 */
export function SkeletonGrid({ count = 3 }: { count?: number }) {
    return (
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {Array.from({ length: count }).map((_, index) => (
                <div
                    key={index}
                    className="h-48 animate-pulse rounded-xl border border-kita-navy-100 bg-kita-navy-50"
                />
            ))}
        </div>
    );
}
