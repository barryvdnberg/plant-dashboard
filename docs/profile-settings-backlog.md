# Profile settings backlog

The Account tab saves profile details and password changes independently. The Display preferences tab saves language and botanical name display together. Add future settings to the tab that owns them, or give them a dedicated tab when they have their own workflow.

| Priority | Candidate | Decision before implementation |
| --- | --- | --- |
| High | Two-factor authentication and recovery codes | Use Filament's account security flow. Decide whether enrollment is required for administrators and how account recovery should work. |
| High | Active sessions and sign-out on other devices | Decide how users should identify a session and how long revoked sessions and their metadata are retained. |
| Medium | Garden reminders and notification preferences | Decide which reminders users can subscribe to and which delivery channels the app supports. Keep per-garden preferences near the garden. |
| Medium | Time zone and measurement units | Define which dates and sizes should use the preference. Keep stored dates and measurements in consistent units. |
| Medium | Profile access for garden users | Decide which account and regional settings belong in the app panel. Keep botanical name display scoped to the admin catalog unless there is a use for it in the garden panel. |
| Later | Accessibility and display | Check which theme and accessibility preferences the browser and Filament already handle before adding persisted settings. |
| Later | Account data export or deletion | Define which garden records belong to the account, what can be exported, and how shared records are handled. |
