@php

	#region USE

	use Illuminate\Support\Arr;

	#endregion

@endphp

<li
	{{ $attributes->twMerge('list-none') }}
>
	<div
		@class([
			'group flex items-center gap-1 overflow-hidden rounded border pr-1',
			'border-primary bg-accent' => $isCurrentPage,
			'border-transparent hover:bg-accent/50' => !$isCurrentPage,
		])
	>
		<a
			class="flex min-w-0 grow items-center gap-2 px-2 py-1.5 text-left"
			href="{{ Arr::get($page, 'live_editor_url') }}"
		>
			<x-narsil::ui.icon.icon-root
				class="size-4 shrink-0"
				name="fa-regular-file"
			/>
			<span
				class="truncate"
			>
				{{ Arr::get($page, 'label') }}
			</span>
		</a>
		@if (Arr::get($page, 'create_url'))
			<x-narsil-cms::blocks.live-editor.page-create-menu
				:choices="Arr::get($page, 'create_types', [])"
			/>
		@endif
	</div>
	@if (Arr::get($page, 'children'))
		<div
			class="ml-3 mt-1 border-l pl-2"
		>
			<ul
				class="grid gap-1"
			>
				@foreach (Arr::get($page, 'children') as $childPage)
					<x-narsil-cms::blocks.live-editor.page-tree-item
						:current-site-page-id="$currentSitePageId"
						:page="$childPage"
					/>
				@endforeach
			</ul>
		</div>
	@endif
</li>
