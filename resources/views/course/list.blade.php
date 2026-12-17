<x-layouts.app title="Courses">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">Browse, search, and manage the institute's courses.</p>
        </div>
        <a href="{{ route('courses.create') }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
            Create Course
        </a>
    </div>

    <div class="mt-6 max-w-md">
        <label for="course-search" class="block text-sm font-medium text-gray-700">Search Courses</label>
        <input type="search" id="course-search" placeholder="Search by course name..."
               class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="w-full min-w-[800px]">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">ID</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Duration</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Fee</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Difficulty</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Active</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody id="course-results" class="divide-y divide-gray-200">
                @forelse ($courses as $course)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $course->id }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $course->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $course->duration }} weeks</td>
                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ number_format($course->fee, 2) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $course->difficulty }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $course->is_active ? 'Yes' : 'No' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-sm">
                            <div class="flex items-center gap-3">
                                <a href="{{ route('courses.show', $course) }}" class="font-medium text-blue-600 hover:text-blue-800">View</a>
                                <a href="{{ route('courses.edit', $course) }}" class="font-medium text-blue-600 hover:text-blue-800">Edit</a>
                                <x-delete-form :action="route('courses.destroy', $course)" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">No courses found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const courseSearchUrl = @json(route('courses.search'));
        const courseShowUrl = @json(route('courses.show', ['course' => '__COURSE_ID__']));
        const courseEditUrl = @json(route('courses.edit', ['course' => '__COURSE_ID__']));
        const courseDeleteUrl = @json(route('courses.destroy', ['course' => '__COURSE_ID__']));
        let searchTimeout;
        let courseController = null;

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[character]);
        }

        function buildTableRow(course) {
            const courseId = encodeURIComponent(course.id);
            const showUrl = courseShowUrl.replace('__COURSE_ID__', courseId);
            const editUrl = courseEditUrl.replace('__COURSE_ID__', courseId);
            const deleteUrl = courseDeleteUrl.replace('__COURSE_ID__', courseId);
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            return `
                <tr class="hover:bg-gray-50">
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">${escapeHtml(course.id)}</td>
                    <td class="px-4 py-3 text-sm font-medium text-gray-900">${escapeHtml(course.name)}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">${escapeHtml(course.duration)} weeks</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td class="px-4 py-3 text-sm text-gray-700">${escapeHtml(course.difficulty)}</td>
                    <td class="px-4 py-3 text-sm text-gray-700">${course.is_active ? 'Yes' : 'No'}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm">
                        <div class="flex items-center gap-3">
                        <a href="${showUrl}" class="font-medium text-blue-600 hover:text-blue-800">View</a>
                        <a href="${editUrl}" class="font-medium text-blue-600 hover:text-blue-800">Edit</a>
                        <form action="${deleteUrl}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="cursor-pointer rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-700">Delete</button>
                        </form>
                        </div>
                    </td>
                </tr>
            `;
        }

        async function searchCourses(search) {
            if (courseController) {
                courseController.abort();
            }

            courseController = new AbortController();
            const params = new URLSearchParams({ search });

            try {
                const response = await fetch(`${courseSearchUrl}?${params}`, {
                    headers: { Accept: 'application/json' },
                    signal: courseController.signal
                });

                if (!response.ok) {
                    throw new Error(`Course search failed with status ${response.status}`);
                }

                const courses = await response.json();
                courseResults.innerHTML = courses.length
                    ? courses.map(buildTableRow).join('')
                    : '<tr><td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">No courses found.</td></tr>';
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Unable to search courses.', error);
                courseResults.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-sm text-red-600">Unable to load courses. Please try again.</td></tr>';
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => searchCourses(this.value), 300);
        });
    </script>
</x-layouts.app>