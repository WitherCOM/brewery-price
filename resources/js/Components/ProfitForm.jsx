import { Form } from '@inertiajs/react';

const inputClass =
    'w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500';

export default function ProfitForm({ profit }) {
    return (
        <Form action="/profile/profit" method="patch" className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <div>
                        <label htmlFor="profit" className="mb-1 block text-sm font-medium text-gray-700">
                            Profit (%)
                        </label>
                        <input
                            id="profit"
                            type="number"
                            name="profit"
                            step="any"
                            min="0"
                            defaultValue={profit}
                            required
                            className={inputClass}
                        />
                        <p className="mt-1 text-xs text-gray-500">Added on top of the ingredient cost in batch prices.</p>
                        {errors.profit && <p className="mt-1 text-sm text-red-600">{errors.profit}</p>}
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                    >
                        {processing ? 'Saving…' : 'Save profit'}
                    </button>
                </>
            )}
        </Form>
    );
}
