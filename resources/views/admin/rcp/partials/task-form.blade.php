<form id="myForm" method="POST" action="{{ route('rcp.work-session.store.task', $work_session) }}"
    class="space-y-4">
    @csrf
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <style>
        #editor {
            border: 0;
            height: min-content;
        }

        .ql-toolbar {
            border: 0 !important;
            background-color: rgb(243 244 246 / var(--tw-bg-opacity));
            border-radius: 0.375rem;
            overflow-y: auto;
            padding: 8px 12px !important;
            margin: 0 !important;
        }

        .ql-editor {
            background-color: rgb(243 244 246 / var(--tw-bg-opacity));
            padding: 8px 12px !important;
        }

        @media (prefers-color-scheme: dark) {
            .ql-toolbar {
                background-color: rgb(55 65 81 / var(--tw-bg-opacity)) !important;
            }

            .ql-editor {
                background-color: rgb(55 65 81 / var(--tw-bg-opacity)) !important;
            }

            .ql-editor.ql-blank::before {
                color: #9ca3af;
                /* Tailwind gray-400 */
            }

            .ql-toolbar {
                background-color: rgb(55 65 81 / var(--tw-bg-opacity)) !important;
            }

            .ql-italic .ql-stroke {
                stroke: white !important;
            }

            .ql-underline .ql-stroke {
                stroke: white !important;
            }

            .ql-bold .ql-stroke {
                stroke: white !important;
            }

            .ql-fill {
                fill: white !important;
            }

            .ql-italic:hover .ql-stroke {
                stroke: #9ca3af !important;
            }

            .ql-underline:hover .ql-stroke {
                stroke: #9ca3af !important;
            }

            .ql-bold:hover .ql-stroke {
                stroke: #9ca3af !important;
            }

            .ql-underline:hover .ql-fill {
                fill: #9ca3af !important;
            }
        }
    </style>
    <div id="editor"
        class="bg-white dark:bg-gray-700 dark:text-white rounded-md h-fit overflow-y-auto">

    </div>

    <textarea id="editor-content" name="content" style="display:none;"></textarea>
    <script>
        const quill = new Quill('#editor', {
            theme: 'snow',
            placeholder: '👈 Wpisz tutaj treść...',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                ]
            }
        });
        // Synchronizuj zawartość edytora z ukrytym polem tekstowym
        document.getElementById('myForm').onsubmit = function () {
            var editorContent = document.getElementById('editor-content');
            editorContent.value = quill.root.innerHTML;
        };
    </script>
    <div class="flex justify-end mt-4">
        <x-button-green type="submit" class="text-lg">
            <i class="fa-solid fa-floppy-disk mr-2"></i>Zapisz
        </x-button-green>
    </div>
</form>