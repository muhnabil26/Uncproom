@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex gap-2 items-center justify-between">

        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-white/10 border border-white/10 cursor-not-allowed leading-5 rounded-md dark:text-gray-300 dark:bg-gray-800 dark:border-gray-700">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-4 py-2 text-sm font-medium text-[#102B22] bg-white border border-[#E0E9E2] leading-5 rounded-md hover:text-[#64756B] focus:outline-none focus:ring ring-[#BFDBBE] focus:border-[#818CF8] active:bg-[#FFFFFF] active:text-[#102B22] transition ease-in-out duration-150 dark:bg-[#1B4032] dark:border-[#475569] dark:text-[#E0E9E2] dark:focus:border-[#818CF8] dark:active:bg-[#334155] dark:active:text-[#64756B] hover:bg-[#FFFFFF] dark:hover:bg-[#334155] dark:hover:text-[#E0E9E2]">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-4 py-2 text-sm font-medium text-[#102B22] bg-white border border-[#E0E9E2] leading-5 rounded-md hover:text-[#64756B] focus:outline-none focus:ring ring-[#BFDBBE] focus:border-[#818CF8] active:bg-[#FFFFFF] active:text-[#102B22] transition ease-in-out duration-150 dark:bg-[#1B4032] dark:border-[#475569] dark:text-[#E0E9E2] dark:focus:border-[#818CF8] dark:active:bg-[#334155] dark:active:text-[#64756B] hover:bg-[#FFFFFF] dark:hover:bg-[#334155] dark:hover:text-[#E0E9E2]">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-white/10 border border-white/10 cursor-not-allowed leading-5 rounded-md dark:text-gray-300 dark:bg-gray-800 dark:border-gray-700">
                {!! __('pagination.next') !!}
            </span>
        @endif

    </nav>
@endif
