import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import BottleIcon from '../../Components/BottleIcon';

const inputClass =
    'w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500';

function BottleModal({ bottle, icons, onClose }) {
    const isEditing = bottle !== null;

    return (
        <div className="fixed inset-0 z-10 flex items-center justify-center bg-black/40 px-4" onClick={onClose}>
            <div
                className="w-full max-w-sm rounded-lg bg-white p-6 shadow-lg"
                onClick={(event) => event.stopPropagation()}
            >
                <h2 className="mb-4 text-lg font-medium text-gray-900">{isEditing ? 'Edit bottle' : 'New bottle'}</h2>
                <Form
                    action={isEditing ? `/bottles/${bottle.id}` : '/bottles'}
                    method={isEditing ? 'patch' : 'post'}
                    onSuccess={onClose}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div>
                                <label className="mb-1 block text-xs font-medium text-gray-700">Name</label>
                                <input
                                    type="text"
                                    name="name"
                                    defaultValue={bottle?.name}
                                    required
                                    autoFocus
                                    className={inputClass}
                                />
                                {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium text-gray-700">Volume (litre)</label>
                                <input
                                    type="number"
                                    name="volume"
                                    step="any"
                                    min="0"
                                    defaultValue={bottle?.volume}
                                    required
                                    className={inputClass}
                                />
                                {errors.volume && <p className="mt-1 text-sm text-red-600">{errors.volume}</p>}
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium text-gray-700">Icon</label>
                                <div className="flex gap-2">
                                    {icons.map((icon) => (
                                        <label
                                            key={icon}
                                            title={icon}
                                            className="flex cursor-pointer items-center rounded-md border border-gray-300 p-2 text-gray-600 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 has-[:checked]:text-amber-700"
                                        >
                                            <input
                                                type="radio"
                                                name="icon"
                                                value={icon}
                                                defaultChecked={(bottle?.icon ?? icons[0]) === icon}
                                                className="sr-only"
                                            />
                                            <BottleIcon name={icon} className="h-6 w-6" />
                                        </label>
                                    ))}
                                </div>
                                {errors.icon && <p className="mt-1 text-sm text-red-600">{errors.icon}</p>}
                            </div>
                            <div className="flex justify-end gap-2">
                                <button type="button" onClick={onClose} className="px-3 py-1.5 text-sm text-gray-600">
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="rounded-md bg-amber-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                                >
                                    Save
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </div>
    );
}

export default function Index({ bottles, icons }) {
    const { flash } = usePage().props;
    // undefined = closed, null = creating, object = editing
    const [modalBottle, setModalBottle] = useState(undefined);

    const remove = (bottle) => {
        if (window.confirm(`Delete ${bottle.name}?`)) {
            router.delete(`/bottles/${bottle.id}`);
        }
    };

    return (
        <AppLayout breadcrumbs={[{ label: 'Dashboard', href: '/' }, { label: 'Bottles' }]}>
            <Head title="Bottles" />
            <div className="mx-auto max-w-3xl px-4 py-10">
                <div className="mb-6 flex items-center justify-between">
                    <h1 className="text-2xl font-semibold text-gray-900">Bottles</h1>
                    <button
                        type="button"
                        onClick={() => setModalBottle(null)}
                        className="rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700"
                    >
                        New bottle
                    </button>
                </div>

                {flash?.success && (
                    <p className="mb-4 rounded-md bg-green-50 px-4 py-2 text-sm text-green-800">{flash.success}</p>
                )}
                {flash?.error && (
                    <p className="mb-4 rounded-md bg-red-50 px-4 py-2 text-sm text-red-800">{flash.error}</p>
                )}

                <div className="rounded-lg bg-white p-6 shadow">
                    {bottles.length === 0 ? (
                        <p className="text-sm text-gray-500">No bottles yet.</p>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="text-gray-500">
                                <tr>
                                    <th className="pb-2 font-medium">Name</th>
                                    <th className="pb-2 text-right font-medium">Volume (L)</th>
                                    <th className="pb-2" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {bottles.map((bottle) => (
                                    <tr key={bottle.id}>
                                        <td className="py-2 text-gray-900">
                                            <span className="flex items-center gap-2">
                                                <BottleIcon name={bottle.icon} className="h-5 w-5 text-amber-700" />
                                                {bottle.name}
                                            </span>
                                        </td>
                                        <td className="py-2 text-right text-gray-700">{bottle.volume}</td>
                                        <td className="py-2 pl-4 text-right">
                                            <div className="flex justify-end gap-3">
                                                <button
                                                    type="button"
                                                    onClick={() => setModalBottle(bottle)}
                                                    className="text-amber-700 hover:underline"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => remove(bottle)}
                                                    className="text-red-600 hover:underline"
                                                >
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>

            {modalBottle !== undefined && (
                <BottleModal
                    key={modalBottle?.id ?? 'new'}
                    bottle={modalBottle}
                    icons={icons}
                    onClose={() => setModalBottle(undefined)}
                />
            )}
        </AppLayout>
    );
}
