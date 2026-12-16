import React, { useRef, useState } from "react";
import { productBarcodeSymbol } from "./productBarcodeSymbol";

function BarcodeGraphic({ symbol }) {
    const quietZone = 11;
    const barHeight = 22;
    const height = barHeight + 5;
    const width = symbol.modules.length + quietZone * 2;
    const center = (symbol.modules.length - 1) / 2;
    const bars = Array.from(symbol.modules.matchAll(/1+/g), (run) => {
        const x = run.index;
        const isGuard = symbol.retail && (x < 3 || x >= symbol.modules.length - 3 || Math.abs(x - center) === 1);
        const barWidth = run[0].length;
        return `M${x + quietZone} 0h${barWidth}v${isGuard ? height : barHeight}h-${barWidth}Z`;
    }).join("");

    return (
        <svg viewBox={`0 0 ${width} ${height}`} width={width * 2} height={height * 2} shapeRendering="crispEdges" role="img" aria-label={`Code-barres ${symbol.format}`} className="block max-w-none">
            <title>{symbol.format}</title>
            <rect width={width} height={height} fill="#fff" />
            <path d={bars} fill="#000" />
        </svg>
    );
}

export function ProductBarcodeValue({ barcode, type }) {
    const codeRef = useRef(null);
    const [copyStatus, setCopyStatus] = useState("");
    const symbol = productBarcodeSymbol(barcode, type);
    const copied = copyStatus === "copied";

    async function copyBarcode() {
        let success = false;

        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(barcode);
                success = true;
            } else {
                const selection = window.getSelection();
                if (selection && codeRef.current) {
                    selection.selectAllChildren(codeRef.current);
                    success = document.execCommand("copy");
                    if (success) selection.removeAllRanges();
                }
            }
        } catch {
            success = false;
        }

        setCopyStatus(success ? "copied" : "failed");
    }

    return (
        <div className="flex items-start gap-2">
            <div className="min-w-0 max-w-72 space-y-1">
                {symbol ? (
                    <div className="overflow-x-auto">
                        <BarcodeGraphic symbol={symbol} />
                    </div>
                ) : (
                    <p className="text-xs text-slate-500">Aperçu indisponible</p>
                )}
                <span ref={codeRef} className="block break-all whitespace-pre-wrap font-mono font-semibold text-slate-900">{barcode}</span>
                <p role="status" className={copyStatus === "failed" ? "text-xs text-red-700" : "sr-only"}>
                    {copied ? "Code-barres copié." : copyStatus === "failed" ? "Copie indisponible. Sélectionnez le code pour le copier." : ""}
                </p>
            </div>
            <span className="group relative shrink-0">
                <button type="button" onClick={copyBarcode} aria-label={`Copier le code-barres ${barcode}`} className="flex size-8 items-center justify-center rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" className="size-4">
                        {copied ? <path d="m5 12 4 4L19 6" /> : <><rect x="8" y="8" width="12" height="12" rx="2" /><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" /></>}
                    </svg>
                </button>
                <span aria-hidden="true" className="pointer-events-none invisible absolute right-0 top-full z-10 mt-1 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-xs font-medium text-white group-hover:visible group-focus-within:visible">
                    {copied ? "Copié" : "Copier le code-barres"}
                </span>
            </span>
        </div>
    );
}
