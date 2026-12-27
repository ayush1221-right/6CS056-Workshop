<x-layouts.app title="Courses">
    <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">Browse, search and manage all courses offered by the institute.</p>
        </div>
        <a href="{{ route('courses.create') }}" class="inline-block cursor-pointer rounded-md bg-blue-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-blue-700">Create Course</a>
    </div>

    <div class="mb-4">
        <label for="course-search" class="mb-1 block text-sm font-medium text-gray-700">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
        >
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[600px] text-left text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">ID</th>
                        <th class="px-4 py-3 font-semibold">Name</th>
                        <th class="px-4 py-3 font-semibold">Duration</th>
                        <th class="px-4 py-3 font-semibold">Fee</th>
                        <th class="px-4 py-3 font-semibold">Difficulty</th>
                        <th class="px-4 py-3 font-semibold">Active</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="course-results" class="divide-y divide-gray-200">
                    @forelse($courses as $course)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3">{{ $course->id }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">{{ $course->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $course->duration }} weeks</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ number_format($course->fee, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $course->difficulty }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $course->is_active ? 'Yes' : 'No' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('courses.show', $course) }}" class="mr-3 font-medium text-blue-600 hover:underline">View</a>
                                <a href="{{ route('courses.edit', $course) }}" class="mr-3 font-medium text-blue-600 hover:underline">Edit</a>
                                <x-delete-form :action="route('courses.destroy', $course)" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">No courses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
    const csrfToken = "{{ csrf_token() }}";
    const searchInput = document.querySelector('#course-search');
    const courseResults = document.querySelector('#course-results');

    let searchTimeout;
    let searchController = null;

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    async function searchCourses(search) {
        // Abort the previous request
        if (searchController) {
            searchController.abort();
        }
        searchController = new AbortController();

        try {
            // Build URLSearchParams with the search term
            const params = new URLSearchParams({ search: search });

            // Send a fetch request to the /courses/search route
            const response = await fetch(`{{ url('/courses/search') }}?${params}`, {
                headers: { 'Accept': 'application/json' },
                signal: searchController.signal
            });

            // Check the response status
            if (!response.ok) {
                throw new Error(`Server error: ${response.status}`);
            }

            const courses = await response.json();

            if (courses.length === 0) {
                courseResults.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">No courses found.</td></tr>';
                return;
            }

            // Update the table using buildTableRow
            courseResults.innerHTML = courses.map(buildTableRow).join('');
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            courseResults.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Something went wrong. Please try again.</td></tr>';
        }
    }

    // Debounced search
    searchInput.addEventListener('input', function () {
        // Clear the previous timeout
        clearTimeout(searchTimeout);
        // Create a new timeout
        searchTimeout = setTimeout(() => {
            searchCourses(this.value);
        }, 400);
    });

    function buildTableRow(course) {
        const fee = Number(course.fee).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const active = course.is_active === true || course.is_active === 1 || course.is_active === '1';

        return `
        <tr class="hover:bg-gray-50">
            <td class="whitespace-nowrap px-4 py-3">${course.id}</td>
            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">${escapeHtml(course.name)}</td>
            <td class="whitespace-nowrap px-4 py-3">${escapeHtml(course.duration)} weeks</td>
            <td class="whitespace-nowrap px-4 py-3">${fee}</td>
            <td class="whitespace-nowrap px-4 py-3">${escapeHtml(course.difficulty)}</td>
            <td class="whitespace-nowrap px-4 py-3">${active ? 'Yes' : 'No'}</td>
            <td class="whitespace-nowrap px-4 py-3">
                <a href="{{ url('/courses') }}/${course.id}" class="mr-3 font-medium text-blue-600 hover:underline">View</a>
                <a href="{{ url('/courses') }}/${course.id}/edit" class="mr-3 font-medium text-blue-600 hover:underline">Edit</a>
                <form action="{{ url('/courses') }}/${course.id}" method="POST" class="inline"
                      onsubmit="return confirm('Are you sure you want to delete this record?')">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="cursor-pointer rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">Delete</button>
                </form>
            </td>
        </tr>`;
    }
    </script>
</x-layouts.app>
