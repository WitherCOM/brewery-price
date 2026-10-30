import { Form, Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../Components/AppLayout';
import BrewfatherCredentialsForm from '../Components/BrewfatherCredentialsForm';

export default function Dashboard({ batchCount, recentBatches, brewfather }) {
    const { auth, flash } = usePage().props;

    return (
        <AppLayout breadcrumbs={[{ label: 'Dashboard' }]}>
            <Head title="Dashboard" />
            <div className="mx-auto max-w-3xl px-4 py-10">
                <div className="mb-1 flex items-center justify-between">
                    <h1 className="text-2xl font-semibold text-gray-900">Dashboard</h1>
                    <Form action="/logout" method="post">
                        <button
                            type="submit"
                            className="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Log out
                        </button>
                    </Form>
                </div>
                <p className="mb-8 text-sm text-gray-600">Welcome back, {auth.user.name}.</p>

                <div className="mb-8 grid gap-4 sm:grid-cols-2">
                    <Link
                        href="/batches"
                        className="rounded-lg bg-white p-6 shadow transition hover:shadow-md"
                    >
                        <p className="text-lg font-medium text-gray-900">Batches</p>
                        <p className="text-sm text-gray-500">View and sync your Brewfather batches</p>
                    </Link>
                    <Link
                        href="/ingredients"
                        className="rounded-lg bg-white p-6 shadow transition hover:shadow-md"
                    >
                        <p className="text-lg font-medium text-gray-900">Ingredients</p>
                        <p className="text-sm text-gray-500">See stock and prices</p>
                    </Link>
                    <Link
                        href="/bottles"
                        className="rounded-lg bg-white p-6 shadow transition hover:shadow-md"
                    >
                        <p className="text-lg font-medium text-gray-900">Bottles</p>
                        <p className="text-sm text-gray-500">Manage bottles and kegs</p>
                    </Link>
                </div>

                <div className="mb-8 rounded-lg bg-white p-6 shadow">
                    <p className="text-sm text-gray-500">Batches</p>
                    <p className="text-3xl font-semibold text-gray-900">{batchCount}</p>
                </div>

                <div className="rounded-lg bg-white p-6 shadow">
                    <h2 className="mb-4 text-lg font-medium text-gray-900">Recent batches</h2>
                    {recentBatches.length === 0 ? (
                        <p className="text-sm text-gray-500">No batches yet.</p>
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {recentBatches.map((batch) => (
                                <li key={batch.id} className="flex justify-between py-2 text-sm">
                                    <span className="text-gray-900">{batch.name}</span>
                                    <span className="text-gray-500">{batch.createdAt}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="mt-8 rounded-lg bg-white p-6 shadow">
                    <h2 className="mb-4 text-lg font-medium text-gray-900">Brewfather credentials</h2>
                    {flash?.success && (
                        <p className="mb-4 rounded-md bg-green-50 px-4 py-2 text-sm text-green-800">{flash.success}</p>
                    )}
                    <BrewfatherCredentialsForm userId={brewfather.userId} apiKeyPreview={brewfather.apiKeyPreview} />
                </div>
            </div>
        </AppLayout>
    );
}
