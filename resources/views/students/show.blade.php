<x-layouts.app :title="$student->name">
    <h1 class="mb-6 text-2xl font-semibold text-gray-900">{{ $student->name }}</h1>

    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm md:p-6">
        <dl class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500">Email</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $student->email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Phone</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $student->phone }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="text-sm text-gray-500">Address</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $student->address }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="text-sm text-gray-500">Date of birth</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $student->date_of_birth->format('d M Y') }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Created</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $student->created_at }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Updated</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $student->updated_at }}</dd>
            </div>
        </dl>
    </div>

    <div class="mt-6 flex flex-col gap-2 sm:flex-row">
        <a href="{{ route('students.edit', $student) }}" class="inline-block cursor-pointer rounded-md bg-blue-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-blue-700">Edit</a>
        <a href="{{ route('students.index') }}" class="inline-block cursor-pointer rounded-md border border-gray-300 bg-white px-4 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-100">Back</a>
    </div>
</x-layouts.app>
