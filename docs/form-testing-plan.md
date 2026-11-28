# Form testing plan

Use the real Filament Livewire pages and actions to test submitted data. For each form, send a representative complete payload, confirm validation and conversion to the expected types, and check the saved record. Treat layout and browser interaction as manual QA for this plan.

## Coverage and order of work

| Priority | Forms | Earlier coverage | Result or next test |
| --- | --- | --- | --- |
| 1 | Cultivar | The [feature suite](../tests/Feature/Filament/Resources/Cultivars/CultivarFormTest.php) covers six tabs, images, and maintenance actions. | **Added.** Submit all six sections together and assert parsed IDs, enums, seasonal color links, matrices, translations, and stored images. A rejected matrix payload leaves the record intact. |
| 2 | Family, genus, species | The [taxonomy form tests](../tests/Feature/Filament/Resources/TaxonomyFormTest.php) cover a parent and a translation. The [family tests](../tests/Feature/Filament/Resources/Families/CreateFamilyTest.php) verify that an uploaded image survives a translation edit. | Cover genus and species image fields and optional values, including clearing a parent where the form allows it. |
| 3 | Garden and garden plant | The [garden tests](../tests/Feature/Auth/GardenSecurityTest.php) and [admin ownership tests](../tests/Feature/Auth/AdminGardenOwnershipTest.php) cover ownership, validation, creation, and moving plants. | The [relation manager tests](../tests/Feature/Filament/Resources/Gardens/GardenPlantFormTest.php) now cover complete create and edit payloads, decimal sizes, clearing size, and rejected edits. Next, cover the complete standalone admin payload. |
| 4 | Garden style, soil type, color | Cultivar tests exercise relationships to all three reference catalogs. Color also has component and model tests. | Cover create and edit through their standalone resource forms. Verify translations, image retention where applicable, and the color form's hex validation. |
| 5 | Language and standalone localizations | The profile tests cover locale preferences. The localized models and inline repeaters have their own tests. | Cover editing a language and its translations. Add standalone localization create, edit, and validation cases alongside the translation integrity changes. |
| 6 | Plant wizard and admin profile | The [plant wizard](../tests/Feature/Filament/Resources/Plants/CreatePlantTest.php) and [profile](../tests/Feature/Filament/Pages/EditProfileTest.php) already have form-level feature coverage. | Expand the wizard payload across taxonomy, plant translations, base details, and named cultivars. Check that each set of values is saved under the correct record. |
