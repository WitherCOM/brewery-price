import { Link } from '@inertiajs/react';

/**
 * @param {{ items: { label: string, href?: string }[] }} props
 */
export default function Breadcrumb({ items }) {
    return (
        <nav aria-label="Breadcrumb">
            <ol className="flex flex-wrap items-center gap-2 text-sm text-gray-500">
                {items.map((item, index) => {
                    const isLast = index === items.length - 1;

                    return (
                        <li key={`${item.label}-${index}`} className="flex items-center gap-2">
                            {index > 0 && <span aria-hidden="true">/</span>}
                            {isLast || !item.href ? (
                                <span aria-current={isLast ? 'page' : undefined} className="font-medium text-gray-900">
                                    {item.label}
                                </span>
                            ) : (
                                <Link href={item.href} className="text-amber-700 hover:underline">
                                    {item.label}
                                </Link>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
