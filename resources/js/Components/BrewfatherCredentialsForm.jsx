import { Form } from '@inertiajs/react';

const inputClass =
    'w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500';

export default function BrewfatherCredentialsForm({ userId, apiKeyPreview }) {
    return (
        <Form action="/profile" method="patch" className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <div>
                        <label htmlFor="brewfather_user_id" className="mb-1 block text-sm font-medium text-gray-700">
                            User ID
                        </label>
                        <input
                            id="brewfather_user_id"
                            type="text"
                            name="brewfather_user_id"
                            defaultValue={userId ?? ''}
                            autoComplete="off"
                            className={inputClass}
                        />
                        {errors.brewfather_user_id && (
                            <p className="mt-1 text-sm text-red-600">{errors.brewfather_user_id}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="brewfather_api_key" className="mb-1 block text-sm font-medium text-gray-700">
                            API key
                        </label>
                        <input
                            id="brewfather_api_key"
                            type="password"
                            name="brewfather_api_key"
                            placeholder={apiKeyPreview ?? ''}
                            autoComplete="off"
                            className={inputClass}
                        />
                        <p className="mt-1 text-xs text-gray-500">
                            {apiKeyPreview ? 'Leave empty to keep the current key.' : 'No key saved yet.'}
                        </p>
                        {errors.brewfather_api_key && (
                            <p className="mt-1 text-sm text-red-600">{errors.brewfather_api_key}</p>
                        )}
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                    >
                        {processing ? 'Saving…' : 'Save credentials'}
                    </button>
                </>
            )}
        </Form>
    );
}
