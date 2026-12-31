<?php
/* Texts the real system needs and the demo does not have. NEW WORDING: Alina has to approve it. */
defined( 'ABSPATH' ) || exit;

return [
	// Sign-in
	'forgotTitle'   => [ 'de' => 'Passwort vergessen', 'en' => 'Forgot your password' ],
	'forgotLead'    => [ 'de' => 'Gib deine E-Mail-Adresse ein. Du erhältst einen Link, mit dem du ein neues Passwort festlegst.', 'en' => 'Enter your email address. You receive a link to set a new password.' ],
	'forgotSend'    => [ 'de' => 'Link senden', 'en' => 'Send link' ],
	'pwShow'        => [ 'de' => 'Anzeigen', 'en' => 'Show' ],
	'pwHide'        => [ 'de' => 'Verbergen', 'en' => 'Hide' ],
	'pwTitle'       => [ 'de' => 'Dein Passwort', 'en' => 'Your password' ],
	'pwLead'        => [ 'de' => 'Lege dein persönliches Passwort fest: mindestens 12 Zeichen, mit Buchstaben und mindestens einer Zahl oder einem Sonderzeichen.', 'en' => 'Set your personal password: at least 12 characters, with letters and at least one number or special character.' ],
	'pwRepeat'      => [ 'de' => 'Passwort wiederholen', 'en' => 'Repeat password' ],
	'pwSave'        => [ 'de' => 'Passwort speichern', 'en' => 'Save password' ],
	'pwWeak'        => [ 'de' => 'Bitte wähle ein stärkeres Passwort: mindestens 12 Zeichen, mit Buchstaben und mindestens einer Zahl oder einem Sonderzeichen.', 'en' => 'Please choose a stronger password: at least 12 characters, with letters and at least one number or special character.' ],
	'pwGuessable'   => [ 'de' => 'Bitte verwende keinen Namen und keine leicht zu erratenden Wörter im Passwort.', 'en' => 'Please do not use your name or easily guessed words in your password.' ],
	'pwMismatch'    => [ 'de' => 'Die beiden Passwörter stimmen nicht überein.', 'en' => 'The two passwords do not match.' ],
	'pwSaved'       => [ 'de' => 'Dein Passwort ist gespeichert. Du kannst dich jetzt anmelden.', 'en' => 'Your password is saved. You can sign in now.' ],
	'linkDead'      => [ 'de' => 'Dieser Link ist nicht mehr gültig.', 'en' => 'This link is no longer valid.' ],
	'linkDeadLead'  => [ 'de' => 'Über „Passwort vergessen?“ erhältst du einen neuen Link. Wenn du zum ersten Mal eingeladen wurdest, schreib Alina bitte über WhatsApp Business.', 'en' => 'Use “Forgot your password?” to get a new link. If this was your first invitation, please message Alina via WhatsApp Business.' ],
	'noEntry'       => [ 'de' => 'Dein Zugang ist gerade nicht aktiv. Bitte schreib Alina über WhatsApp Business.', 'en' => 'Your access is not active at the moment. Please message Alina via WhatsApp Business.' ],
	'sessionOver'   => [ 'de' => 'Du wurdest nach längerer Inaktivität abgemeldet. Kopiere deinen Text, bevor du dich neu anmeldest.', 'en' => 'You were signed out after a longer period of inactivity. Copy your text before you sign in again.' ],
	'saveError'     => [ 'de' => 'Das hat gerade nicht funktioniert. Bitte versuche es noch einmal.', 'en' => 'That did not work just now. Please try again.' ],
	'unreadable'    => [ 'de' => '[Dieser Text kann gerade nicht gelesen werden.]', 'en' => '[This text cannot be read at the moment.]' ],
	'notFound'      => [ 'de' => 'Diese Seite gibt es nicht.', 'en' => 'This page does not exist.' ],

	// Two-step
	'setupTitle'    => [ 'de' => 'Zwei-Schritt-Bestätigung einrichten', 'en' => 'Set up two-step verification' ],
	'setupLead'     => [ 'de' => 'Öffne eine Authenticator-App auf deinem Telefon, scanne den Code und gib danach die 6 Ziffern ein, die die App anzeigt. Auf dem iPhone geht das mit der App „Passwörter“, auf Android zum Beispiel mit „Google Authenticator“ (kostenlos).', 'en' => 'Open an authenticator app on your phone, scan the code and then enter the 6 digits the app shows. On an iPhone you can use the “Passwords” app, on Android for example “Google Authenticator” (free).' ],
	'setupKey'      => [ 'de' => 'Oder gib diesen Schlüssel in der App ein:', 'en' => 'Or enter this key in the app:' ],
	'recoverTitle'  => [ 'de' => 'Deine Ersatzcodes', 'en' => 'Your recovery codes' ],
	'recoverLead'   => [ 'de' => 'Falls dein Telefon verloren geht, kannst du dich mit einem dieser Codes anmelden. Jeder gilt einmal. Bewahre sie sicher auf, sie werden nur jetzt angezeigt.', 'en' => 'If you lose your phone, you can sign in with one of these codes. Each works once. Keep them safe, they are only shown now.' ],
	'recoverDone'   => [ 'de' => 'Ich habe die Codes gespeichert', 'en' => 'I have saved the codes' ],
	'recoverHint'   => [ 'de' => 'Telefon nicht zur Hand? Gib einen deiner Ersatzcodes ein.', 'en' => 'Phone not at hand? Enter one of your recovery codes.' ],
	'twoOn'         => [ 'de' => 'Eingerichtet', 'en' => 'Set up' ],
	'twoOff'        => [ 'de' => 'Nicht eingerichtet', 'en' => 'Not set up' ],
	'twoStart'      => [ 'de' => 'Einrichten', 'en' => 'Set up' ],
	'twoStop'       => [ 'de' => 'Ausschalten', 'en' => 'Turn off' ],
	'twoClientLead' => [ 'de' => 'Ein zweiter Schritt bei der Anmeldung, mit einer Authenticator-App auf deinem Telefon.', 'en' => 'A second step when you sign in, using an authenticator app on your phone.' ],
	'twoReset'      => [ 'de' => 'Zwei-Schritt zurücksetzen', 'en' => 'Reset two-step' ],
	'twoResetDone'  => [ 'de' => 'Zwei-Schritt-Bestätigung zurückgesetzt.', 'en' => 'Two-step verification reset.' ],
	'twoSaved'      => [ 'de' => 'Zwei-Schritt-Bestätigung gespeichert.', 'en' => 'Two-step verification saved.' ],

	// Consent
	'withdraw'      => [ 'de' => 'Einwilligung widerrufen', 'en' => 'Withdraw consent' ],
	'withdrawAsk'   => [ 'de' => 'Möchtest du deine Einwilligung widerrufen? Du wirst abgemeldet und kannst erst nach erneuter Zustimmung weiterschreiben. Deine Einträge werden dadurch nicht sofort gelöscht. Schreib Alina bitte, wenn du das möchtest.', 'en' => 'Do you want to withdraw your consent? You will be signed out and can only continue after agreeing again. This does not delete your entries immediately. Please message Alina if you want that.' ],
	'consentFact'   => [ 'de' => 'Einwilligung', 'en' => 'Consent' ],
	'consentNone'   => [ 'de' => 'nicht erteilt', 'en' => 'not given' ],

	// Alina
	'language'      => [ 'de' => 'Sprache', 'en' => 'Language' ],
	'german'        => [ 'de' => 'Deutsch', 'en' => 'German' ],
	'english'       => [ 'de' => 'Englisch', 'en' => 'English' ],
	'endHint'       => [ 'de' => 'Leer lassen: Das Ende ergibt sich aus dem Programm.', 'en' => 'Leave empty: the end follows from the programme.' ],
	'endSave'       => [ 'de' => 'Ende speichern', 'en' => 'Save end date' ],
	'endBad'        => [ 'de' => 'Bitte wähle ein Datum in der Zukunft und nach dem Beginn.', 'en' => 'Please choose a date in the future and after the start.' ],
	'endSaved'      => [ 'de' => 'Zugang geändert.', 'en' => 'Access changed.' ],
	'endAsk'        => [ 'de' => 'Zugang jetzt beenden? Die Klientin wird abgemeldet und erhält eine E-Mail.', 'en' => 'End access now? The client is signed out and gets an email.' ],
	'emailTaken'    => [ 'de' => 'Mit dieser E-Mail-Adresse gibt es bereits einen Zugang.', 'en' => 'There is already an access with this email address.' ],
	'inviteAgain'   => [ 'de' => 'Einladung erneut senden', 'en' => 'Send invitation again' ],
	'mailFailed'    => [ 'de' => 'Gespeichert, aber die E-Mail konnte nicht gesendet werden.', 'en' => 'Saved, but the email could not be sent.' ],
	'continueThis'  => [ 'de' => 'Schreib hier weiter.', 'en' => 'Continue writing here.' ],
	'mailsAll'      => [ 'de' => 'Alle E-Mails', 'en' => 'All emails' ],
	'mailToYou'     => [ 'de' => 'Neue Reflexion (an dich)', 'en' => 'New reflection (to you)' ],
	'mailForgot'    => [ 'de' => 'Passwort vergessen', 'en' => 'Forgot password' ],
	'loginsTitle'   => [ 'de' => 'Technische Zugriffe', 'en' => 'Technical access' ],
	'loginsLead'    => [ 'de' => 'Jede Anmeldung in der WordPress-Verwaltung, die letzten zehn.', 'en' => 'Every sign-in to the WordPress administration, the last ten.' ],
	'loginsNone'    => [ 'de' => 'Bisher keine.', 'en' => 'None so far.' ],

	// Emails without wording in the demo
	'mNewS'         => [ 'de' => 'Eine neue Reflexion wartet auf dich', 'en' => 'A new reflection is waiting for you' ],
	'mNewB'         => [ 'de' => '{1} hat in ihrem Clarity Mirror geschrieben. Melde dich an, um die Reflexion zu lesen und zu antworten.', 'en' => '{1} has written in her Clarity Mirror. Sign in to read the reflection and reply.' ],
	'mForgotS'      => [ 'de' => 'Neues Passwort für deinen Clarity Mirror', 'en' => 'New password for your Clarity Mirror' ],
	'mForgotB'      => [ 'de' => 'über den folgenden Link legst du ein neues Passwort fest. Der Link ist 2 Stunden gültig. Deine Einträge bleiben erhalten. Wenn du das nicht angefordert hast, kannst du diese E-Mail ignorieren.', 'en' => 'use the link below to set a new password. The link is valid for 2 hours. Your entries stay as they are. If you did not request this, you can ignore this email.' ],
	'mInvite2fa'    => [ 'de' => 'Für die Anmeldung brauchst du außerdem eine Authenticator-App auf deinem Telefon. Wir richten sie bei deiner ersten Anmeldung Schritt für Schritt ein.', 'en' => 'To sign in you also need an authenticator app on your phone. You set it up step by step when you sign in for the first time.' ],
	'mBtnPassword'  => [ 'de' => 'Passwort festlegen', 'en' => 'Set your password' ],
	'mBtnSignIn'    => [ 'de' => 'Zum Clarity Mirror', 'en' => 'Go to the Clarity Mirror' ],
];
