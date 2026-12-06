<div class="editor" data-attachment-upload data-editor-for="{{ $textareaId }}">
    <div class="editor-toolbar">
        <button type="button" data-editor-action="bold" title="Bold"><b>B</b></button>
        <button type="button" data-editor-action="italic" title="Italic"><i>I</i></button>
        <button type="button" data-editor-action="underline" title="Underline"><u>U</u></button>
        <button type="button" data-editor-action="strike" title="Strikethrough"><s>S</s></button>
        <span style="width:1px;background:var(--separator);margin:3px 4px;"></span>
        <button type="button" data-editor-action="link" title="Link"><x-icon name="link" /></button>
        <button type="button" data-editor-action="image" title="Image"><x-icon name="image" /></button>
        <button type="button" data-editor-action="quote" title="Quote"><x-icon name="quote" /></button>
        <button type="button" data-editor-action="code" title="Code">&lt;/&gt;</button>
        <button type="button" data-editor-action="spoiler" title="Spoiler"><x-icon name="eye-off" /></button>
        <button type="button" data-editor-action="list" title="List"><x-icon name="list" /></button>
        <span style="width:1px;background:var(--separator);margin:3px 4px;"></span>
        <button type="button" data-editor-action="preview" title="Preview"><x-icon name="eye" /></button>
    </div>
    <textarea
        id="{{ $textareaId }}"
        name="{{ $textareaName ?? 'message' }}"
        data-mention
        @if(isset($draftType)) data-draft-type="{{ $draftType }}" data-draft-key="{{ $draftKey }}" @endif
        placeholder="{{ $placeholder ?? 'Write your reply…' }}"
    >{{ $value ?? '' }}</textarea>
    <div class="editor-preview"></div>
    <div class="editor-footer">
        <span data-draft-status></span>
        @if(($showAttachments ?? true) && auth()->check())
            <label class="linkButton" style="font-size:12.5px;cursor:pointer;">
                <x-icon name="paperclip" /> Attach files
                <input type="file" multiple hidden>
            </label>
        @endif
    </div>
    <div class="attachmentList" style="padding:0 12px;"></div>
</div>
<input type="hidden" name="temp_hash" value="">
