<div
	{{ $attributes->twMerge('shrink-0')->merge([
    'data-slot' => 'page-create-menu',
]) }}
>
	<x-narsil::ui.dropdown-menu.dropdown-menu-root>
		<x-narsil::ui.dropdown-menu.dropdown-menu-trigger
			aria-label="{{ trans('narsil-cms::live-editor.pages.create') }}"
			size="icon-sm"
		>
			<x-narsil::ui.icon.icon-root name="fa-regular-plus" />
		</x-narsil::ui.dropdown-menu.dropdown-menu-trigger>
		<x-narsil::ui.dropdown-menu.dropdown-menu-portal>
			<x-narsil::ui.dropdown-menu.dropdown-menu-positioner align="end">
				<x-narsil::ui.dropdown-menu.dropdown-menu-popup>
					@foreach ($choices as $choice)
						<x-narsil::ui.dropdown-menu.dropdown-menu-item :href="$choice['url']">
							{{ $choice['label'] }}
						</x-narsil::ui.dropdown-menu.dropdown-menu-item>
					@endforeach
				</x-narsil::ui.dropdown-menu.dropdown-menu-popup>
			</x-narsil::ui.dropdown-menu.dropdown-menu-positioner>
		</x-narsil::ui.dropdown-menu.dropdown-menu-portal>
	</x-narsil::ui.dropdown-menu.dropdown-menu-root>
</div>
