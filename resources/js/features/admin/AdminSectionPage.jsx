import React from "react";

export function AdminSectionPage({ title }) {
    return (
        <section className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h2 className="mt-2 text-2xl font-semibold tracking-tight text-slate-950">{title}</h2>
            <p className="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
                Cette section est prête à accueillir les fonctionnalités de {title.toLowerCase()}.
            </p>
        </section>
    );
}
