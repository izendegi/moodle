define(['jquery', 'core/ajax', 'core/notification', 'core/str', 'core/templates'],
function($, Ajax, Notification, Str, Templates) {
    return {
        init: function(typeformid, workspaceid, courseid) {
            let workspaceSelect = $('#' + workspaceid);
            let formSelect = $('#' + typeformid);
            let titleHidden = $('input[name="typeformtitle"]');
            let typeformidHidden = $('input[name="typeformid"]');
            let fieldsContainer = $('#typeform-hiddenfields');
            let fieldsInfo = $('#typeform-hiddenfields-info');
            // Fetched on page load so it is ready the moment a survey is chosen.
            const loadingText = Str.get_string('loadinghelp', 'core');

            /**
             * Replace the hidden field boxes with the ones of the chosen survey.
             *
             * The names come from the server already limited to letters, digits, hyphens and
             * underscores, so they can go into the element name and the label as they are.
             *
             * @param {String} formid Typeform form ID, or '' / '0' when no survey is chosen.
             */
            async function loadHiddenFields(formid) {
                fieldsContainer.empty();
                if (!formid || formid == 0) {
                    fieldsInfo.text(await Str.get_string('hiddenfieldsnoform', 'mod_typeform'));
                    return;
                }

                const request = Ajax.call([{
                    methodname: 'mod_typeform_get_form_hidden_fields',
                    args: {formid: formid, courseid: courseid}
                }])[0];
                // Typeform takes a moment to answer; without this the section looks empty.
                // Bootstrap spinner in the theme colour, so the wait does not go unnoticed.
                fieldsInfo.empty().append(
                    $('<span class="spinner-border spinner-border-sm text-primary me-2" aria-hidden="true"></span>'),
                    $('<span class="text-primary"></span>').text(await loadingText)
                );
                const response = await request;

                let infokey = response.fields.length ? 'hiddenfieldsdesc' : 'nohiddenfields';
                if (!response.success) {
                    infokey = 'errorloadinghiddenfields';
                }
                const info = await Str.get_string(infokey, 'mod_typeform');
                const rendered = await Promise.all(response.fields.map(name => Templates.renderForPromise(
                    'core_form/element-text',
                    {
                        label: name,
                        element: {
                            id: 'id_hiddenfields_' + name,
                            name: 'hiddenfields[' + name + ']',
                            value: '',
                            size: 48,
                            type: 'text',
                            wrapperid: 'fitem_id_hiddenfields_' + name,
                            iderror: 'id_error_hiddenfields_' + name,
                        },
                    }
                )));

                // Another survey may have been chosen while Typeform was answering.
                if (typeformidHidden.val() !== formid) {
                    return;
                }
                fieldsContainer.empty();
                fieldsInfo.text(info);
                rendered.forEach(({html, js}) => Templates.appendNodeContents(fieldsContainer, html, js));
            }

            formSelect.on('change', function() {
                let selectedValue = $(this).val();
                $(this).find('option').removeAttr('selected');
                $(this).find('option[value="' + selectedValue + '"]').attr('selected', 'selected');
                $('#' + typeformid).val(selectedValue);
                let selectedText = $(this).find('option:selected').text();
                titleHidden.val(selectedText);
                typeformidHidden.val(selectedValue);
                loadHiddenFields(selectedValue).catch(Notification.exception);
            });
            workspaceSelect.on('change', function() {
                let workspacevalue = $(this).val();

                // The survey list is about to change, so the boxes of the previous survey go too.
                loadHiddenFields('').catch(Notification.exception);

                // Limpiar el segundo select
                formSelect.empty().append('<option value="0">Cargando...</option>');

                if (workspacevalue == 0) {
                    formSelect.empty().append('<option value="0">Esperando categoría...</option>');
                    return;
                }

                Ajax.call([{
                    methodname: 'mod_typeform_get_workspace_forms',
                    args: { id: workspacevalue }
                }])[0].then(response => {
                    if (response.success) {
                        formSelect.empty();
                        formSelect.append('<option value="0">Seleccione un producto...</option>');
                        $.each(response.list, function(key, form) {
                            let option = $('<option></option>')
                                .attr('value', form.id)
                                .text(form.name);
                            formSelect.append(option);
                        });
                    }
                }).catch(Notification.exception);
            });
        }
    };
});
