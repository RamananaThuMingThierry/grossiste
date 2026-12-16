import React, { useState } from "react";

export function ProductPreviewImage({ image, name }) {
    const [failedUrl, setFailedUrl] = useState(null);

    return (
        <div className="flex size-12 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
            {image?.url && image.url !== failedUrl ? (
                <img src={image.url} alt={image.alt_text || (name ? `Image de ${name}` : "Image du produit")} loading="lazy" onError={() => setFailedUrl(image.url)} className="size-full object-contain" />
            ) : (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" className="size-5 text-slate-400" role="img" aria-label="Aucune image">
                    <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" /><path d="m3.5 7.7 8.5 4.4 8.5-4.4M12 12v9" />
                </svg>
            )}
        </div>
    );
}
