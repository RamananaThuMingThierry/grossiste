import React, { useEffect, useId, useRef, useState } from "react";

const allCategories = { code: "", name: "Toutes les catégories" };

function categoryLabel(category) {
    return category.code ? `${category.name} (${category.code})` : category.name;
}

function normalizeSearch(text) {
    return text.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLocaleLowerCase("fr");
}

export function StockCategorySelect({ options, value }) {
    const inputId = useId();
    const listId = `${inputId}-options`;
    const activeOptionRef = useRef(null);
    const [selectedCode, setSelectedCode] = useState(value);
    const [search, setSearch] = useState(null);
    const [activeIndex, setActiveIndex] = useState(-1);
    const isOpen = search !== null;
    const selectedOption = options.find(({ code }) => code === selectedCode) ?? allCategories;
    const searchText = normalizeSearch(search?.trim() ?? "");
    const matchingOptions = isOpen
        ? [allCategories, ...options].filter((category) => normalizeSearch(categoryLabel(category)).includes(searchText))
        : [];
    const activeOption = matchingOptions[activeIndex];

    useEffect(() => {
        activeOptionRef.current?.scrollIntoView({ block: "nearest" });
    }, [activeIndex]);

    function openOptions() {
        if (!isOpen) setSearch("");
    }

    function closeOptions() {
        setSearch(null);
        setActiveIndex(-1);
    }

    function selectOption(option) {
        setSelectedCode(option.code);
        closeOptions();
    }

    function handleKeyDown(event) {
        if (event.nativeEvent.isComposing) return;

        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            openOptions();
            const direction = event.key === "ArrowDown" ? 1 : -1;
            const optionCount = isOpen ? matchingOptions.length : options.length + 1;
            const startIndex = direction === 1 ? -1 : optionCount;

            if (optionCount > 0) {
                setActiveIndex((index) => Math.max(0, Math.min((index < 0 ? startIndex : index) + direction, optionCount - 1)));
            }
        }

        if (event.key === "Enter" && isOpen) {
            event.preventDefault();
            const option = activeOption ?? (matchingOptions.length === 1 ? matchingOptions[0] : undefined);

            if (option) selectOption(option);
        }

        if (event.key === "Escape" && isOpen) {
            event.preventDefault();
            event.stopPropagation();
            closeOptions();
        }
    }

    return (
        <div className="grid min-w-0 gap-1.5 text-sm text-slate-700">
            <label htmlFor={inputId} id={`${inputId}-label`}>Catégorie</label>
            <input type="hidden" name="category_code" value={selectedCode} />
            <div className="relative min-w-0">
                <input
                    id={inputId}
                    type="text"
                    role="combobox"
                    value={search ?? categoryLabel(selectedOption)}
                    placeholder="Rechercher par nom ou code…"
                    autoComplete="off"
                    aria-autocomplete="list"
                    aria-expanded={isOpen}
                    aria-controls={isOpen ? listId : undefined}
                    aria-activedescendant={activeOption ? `${listId}-${activeIndex}` : undefined}
                    onFocus={openOptions}
                    onClick={openOptions}
                    onBlur={closeOptions}
                    onChange={(event) => {
                        setSearch(event.target.value);
                        setActiveIndex(-1);
                    }}
                    onKeyDown={handleKeyDown}
                    className="block w-full min-w-0 rounded-lg border border-slate-300 py-2 pr-9 pl-3 text-slate-900"
                />
                <span aria-hidden="true" className={`pointer-events-none absolute top-1/2 right-4 size-2 -translate-y-1/2 border-r-2 border-b-2 border-slate-500 ${isOpen ? "-rotate-135" : "rotate-45"}`} />
            </div>
            {isOpen && (
                <div className="min-w-0 rounded-lg border border-slate-200 bg-white">
                    <ul id={listId} role="listbox" aria-labelledby={`${inputId}-label`} className="max-h-44 overflow-y-auto overscroll-contain">
                        {matchingOptions.map((option, index) => {
                            const isSelected = activeOption ? index === activeIndex : option.code === selectedCode;

                            return (
                                <li
                                    id={`${listId}-${index}`}
                                    key={option.code}
                                    ref={index === activeIndex ? activeOptionRef : undefined}
                                    role="option"
                                    aria-selected={isSelected}
                                    onMouseDown={(event) => event.preventDefault()}
                                    onClick={() => selectOption(option)}
                                    className={`cursor-pointer px-3 py-2 wrap-break-word ${isSelected ? "bg-emerald-50 text-emerald-900" : "hover:bg-slate-50"}`}
                                >
                                    {categoryLabel(option)}
                                </li>
                            );
                        })}
                    </ul>
                    {matchingOptions.length === 0 && <p role="status" className="px-3 py-2 text-slate-500">Aucune catégorie trouvée.</p>}
                </div>
            )}
        </div>
    );
}
