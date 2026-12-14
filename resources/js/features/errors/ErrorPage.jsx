import { Link, useNavigate } from "react-router-dom";
import { Icon } from "../../components/Icon";
import { useAuth } from "../../hooks/useAuth";

const errorContent = {
    403: {
        icon: "lock",
        title: "Accès refusé",
        message: "Vous n'avez pas les autorisations nécessaires pour accéder à cette page.",
        action: "Retour au tableau de bord",
    },
    404: {
        icon: "fileQuestion",
        title: "Page introuvable",
        message: "La page demandée n'existe pas ou a été déplacée.",
        action: "Retour à l'accueil",
    },
    505: {
        icon: "serverCrash",
        title: "Erreur serveur",
        message: "Une erreur technique est survenue. Réessayez plus tard ou contactez l'administrateur.",
        action: "Retour au tableau de bord",
    },
};


export function ErrorPage({ statusCode = 404 }) {
    const navigate = useNavigate();
    const { user } = useAuth();
    const content = errorContent[statusCode] || errorContent[404];
    const dashboardPath = user?.is_super_admin ? "/super-admin" : user ? "/dashboard" : "/login";
    const primaryPath = statusCode === 404 && !user ? "/login" : dashboardPath;

    return (
        <main className="flex min-h-screen items-center justify-center bg-zinc-100 px-4 py-8 text-zinc-950">
            <section className="w-full max-w-xl rounded-md border border-zinc-200 bg-white p-6 text-center shadow-sm sm:p-8">
                <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-md bg-emerald-50 text-emerald-700">
                    <Icon name={content.icon} className="h-7 w-7" />
                </div>
                <p className="mt-6 text-sm font-semibold uppercase text-zinc-500">Erreur {statusCode}</p>
                <h1 className="mt-2 text-2xl font-semibold text-zinc-950">{content.title}</h1>
                <p className="mt-3 text-sm leading-6 text-zinc-600">{content.message}</p>
                <div className="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
                    <Link to={primaryPath} className="inline-flex min-h-10 items-center justify-center rounded-md bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        {content.action}
                    </Link>
                    <button
                        type="button"
                        onClick={() => navigate(-1)}
                        className="inline-flex min-h-10 items-center justify-center rounded-md border border-zinc-300 bg-white px-4 text-sm font-medium text-zinc-700 transition hover:bg-zinc-50"
                    >
                        Page précédente
                    </button>
                </div>
            </section>
        </main>
    );
}
