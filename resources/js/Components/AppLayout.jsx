import Breadcrumb from './Breadcrumb';

export default function AppLayout({ breadcrumbs, children }) {
    return (
        <>
            <header className="border-b border-gray-200 bg-white">
                <div className="mx-auto max-w-4xl px-4 py-3">
                    <Breadcrumb items={breadcrumbs} />
                </div>
            </header>
            {children}
        </>
    );
}
