@if (empty($canReact) || empty($context['user']['is_logged']))
	<hr @if (! $canReact) class="hidden" @endif>
	<div class="reactions">
		@foreach ($buttons as $button)
			@isset ($reactions[$button['name']])
				<button title="{{ $button['title'] }}">{{ $button['emoji'] }} {{ $reactions[$button['name']] }}</button>
			@endisset
		@endforeach
	</div>
@else
	<hr>
	<div x-data='{
		showButtons: false,
		buttons: [],
		reactions: [],
		init() {
			this.buttons = @json($buttons);
			this.reactions = @json($reactions);
			window.pageReactions = this;
		}
	}'>
		<div class="reactions">
			<template x-for="reaction in buttons">
				<button x-show="reactions[reaction.name] > 0" :title="reaction.title" x-text="reaction.emoji + ' ' + reactions[reaction.name]"></button>
			</template>
		</div>
		<button class="add_reaction" x-show="!showButtons" @click="showButtons = true" :style="Object.keys(reactions).length === 0 && { marginLeft: '0' }">➕</button>
		<div class="reactions" x-show="showButtons" @click.outside="showButtons = false">
			<template x-for="reaction in buttons">
				<button class="button" @click="$dispatch('addReaction', { reaction: reaction.name })" :title="reaction.title" x-text="reaction.emoji"></button>
			</template>
		</div>
	</div>
@endif
