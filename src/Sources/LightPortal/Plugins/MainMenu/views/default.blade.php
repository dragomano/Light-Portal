<table class="table_grid centertext">
	<caption class="title_bar">{{ $txt['lp_portal'] }}</caption>
	<tbody>
	<tr class="popup_content">
		<td class="descbox" colspan="2">
			<strong>{{ $pluginTxt['menu_item'] }}</strong>
		</td>
	</tr>
	@php $i = 0; @endphp
	@foreach ($context['lp_languages'] as $lang)
		<tr class="bg {{ $i++ % 2 === 0 ? 'odd' : 'even' }}">
			<td><strong>{{ $lang['name'] }}</strong></td>
			<td>
				<input
					type="text"
					name="portal_item_langs[{{ $lang['filename'] }}]"
					placeholder="{{ $lang['filename'] }}"
					value="{{ $portalLangs[$lang['filename']] ?? '' }}"
				>
			</td>
		</tr>
	@endforeach
	</tbody>
</table>

<table class="table_grid centertext">
	<caption class="title_bar">{{ $txt['lp_forum'] }}</caption>
	<tbody>
	<tr class="popup_content">
		<td class="descbox" colspan="2">
			<strong>{{ $pluginTxt['menu_item'] }}</strong>
		</td>
	</tr>
	@php $i = 0; @endphp
	@foreach ($context['lp_languages'] as $lang)
		<tr class="bg {{ $i++ % 2 === 0 ? 'odd' : 'even' }}">
			<td><strong>{{ $lang['name'] }}</strong></td>
			<td>
				<input
					type="text"
					name="forum_item_langs[{{ $lang['filename'] }}]"
					placeholder="{{ $lang['filename'] }}"
					value="{{ $forumLangs[$lang['filename']] ?? '' }}"
				>
			</td>
		</tr>
	@endforeach
	</tbody>
</table>

<input type="hidden" name="items">
