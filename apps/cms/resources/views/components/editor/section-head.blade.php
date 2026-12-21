{{-- A section's heading fields (eyebrow, heading, intro), as the payload's section head holds them. --}}
@props(['path'])
<div class="form-grid">
<x-editor.text :path="$path.'.eyebrow'" label="Eyebrow" />
<x-editor.text :path="$path.'.heading'" label="Heading" required />
<x-editor.text :path="$path.'.intro'" label="Intro" :rows="3" full />
</div>
