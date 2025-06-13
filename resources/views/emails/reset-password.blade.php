<x-mail::message>
{{-- The body of your message. --}}
Bienvenue à LOGIX,

Pour réinitialiser votre mot de passe, cliquez sur le lien ci-dessous :

<x-mail::button :url="$url" color="primary">
Réinitialisation de mot de passe
</x-mail::button>

Nous avons hâte de vous accueillir et de vous offrir une expérience exceptionnelle.

Si vous avez des questions ou des préoccupations, n'hésitez pas à nous contacter.

Merci encore et à très bientôt sur LOGIX !

Cordialement,<br>
L'équipe LOGIX

</x-mail::message>
