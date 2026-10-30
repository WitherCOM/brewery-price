import { Form, Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

export default function Index({ batches }) {
    const { flash } = usePage().props;

    return (
        <AppLayout breadcrumbs={[{ label: 'Dashboard', href: '/' }, { label: 'Batches' }]}>
            <Head title="Batches" />
            <div className="mx-auto max-w-3xl px-4 py-10">
                <div className="mb-6 flex items-center justify-between">
                    <h1 className="text-2xl font-semibold text-gray-900">Batches</h1>

                    <Form action="/batches" method="post">
                        {({ processing }) => (
                            <button
                                type="submit"
                                disabled={processing}
                                className="rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                            >
                                {processing ? 'Syncing…' : 'Sync from Brewfather'}
                            </button>
                        )}
                    </Form>
                </div>

                {flash?.success && (
                    <p className="mb-4 rounded-md bg-green-50 px-4 py-2 text-sm text-green-800">{flash.success}</p>
                )}
                {flash?.error && (
                    <p className="mb-4 rounded-md bg-red-50 px-4 py-2 text-sm text-red-800">{flash.error}</p>
                )}

                <div className="rounded-lg bg-white p-6 shadow">
                    {batches.length === 0 ? (
                        <p className="text-sm text-gray-500">No batches yet. Sync from Brewfather to import them.</p>
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {batches.map((batch) => (
                                <li key={batch.id}>
                                    <Link
                                        href={`/batches/${batch.id}`}
                                        className="flex justify-between py-2 text-sm hover:bg-gray-50"
                                    >
                                        <span className="text-gray-900">{batch.name}</span>
                                        <span className="flex gap-6">
                                            <span
                                                title={
                                                    batch.bottle_prices.length === 0
                                                        ? 'No bottles defined'
                                                        : batch.bottle_prices
                                                              .map(
                                                                  (bottle) =>
                                                                      `${bottle.name}: ${bottle.price === null ? '–' : bottle.price.toFixed(2)}`,
                                                              )
                                                              .join('\n')
                                                }
                                                className="cursor-help text-gray-900"
                                            >
                                                {batch.total_price.toFixed(2)}
                                            </span>
                                            <span className="text-gray-500">{batch.createdAt}</span>
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
