{{-- Poll tiap 3 detik — update data panel tanpa reload manual --}}
<div wire:poll.3s="sync" class="hidden" aria-hidden="true"></div>
