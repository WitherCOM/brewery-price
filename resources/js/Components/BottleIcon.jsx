const paths = {
    bottle: 'M10 2h4v3l1.5 3v12a2 2 0 0 1-2 2h-3a2 2 0 0 1-2-2V8L10 5V2z',
    can: 'M7 5h10v15a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V5z M7 5a5 1.5 0 0 1 10 0 M7 9h10',
    keg: 'M6 6h12v14H6z M6 10h12 M6 16h12 M9 3h6v3H9z',
};

export default function BottleIcon({ name, className = 'h-5 w-5' }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinejoin="round"
            className={className}
            aria-hidden="true"
        >
            <path d={paths[name] ?? paths.bottle} />
        </svg>
    );
}
