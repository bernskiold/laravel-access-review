<?php

return [

    'title' => 'Behörighetsgranskning :period: :app',

    'summary' => '{0} Den här granskningen har inga användare.|{1} Den här granskningen har :count användare. Granska användarens behörighet.|[2,*] Den här granskningen har :count användare. Granska varje användares behörighet.',

    'partial' => 'Den här granskningen innehåller bara de roller som du granskar.',

    'steps' => [
        'needed' => 'Behöver personen fortfarande behörigheten? Leta efter personer som har slutat eller bytt uppdrag.',
        'correct' => 'Är varje roll rätt? Ge den lägsta behörighet som personen behöver.',
        'remove' => 'Ta bort behörigheter som inte stämmer.',
        'record' => 'Skriv varje beslut i den bifogade filen. Spara filen som dokumentation av granskningen.',
    ],

    'action' => 'Hantera användare',

    'heading' => ':name (:count)',
    'unlisted_roles' => 'Den bifogade filen visar användarna i dessa roller: :roles.',
    'empty_roles' => 'Inga användare har dessa roller: :roles.',

    'direct_permissions' => 'Rättigheter som användare har fått direkt',

    'unknown_roles' => 'Dessa roller finns i konfigurationen men existerar inte: :roles. Rätta konfigurationen.',
    'hidden_users' => '{1} :count användare till har en roll eller en rättighet men finns inte med i granskningen. Applikationen utelämnar användaren, till exempel för att den är inaktiv. Kontrollera att användaren inte kan logga in.|[2,*] :count användare till har en roll eller en rättighet men finns inte med i granskningen. Applikationen utelämnar användarna, till exempel för att de är inaktiva. Kontrollera att de inte kan logga in.',
    'deleted_users' => '{1} :count borttagen användare har fortfarande en roll eller en rättighet. Användaren finns inte med i granskningen.|[2,*] :count borttagna användare har fortfarande en roll eller en rättighet. Användarna finns inte med i granskningen.',
    'excluded_roles' => 'Den här granskningen innehåller inte dessa roller: :roles.',
    'missing_recipients' => 'Behörighetsgranskningen har inga mottagare. Ange ACCESS_REVIEW_MAIL_TO, eller lägg till en mottagare i "access-review.recipients". Sätt "access-review.frequency" till null för att stoppa den schemalagda granskningen.',
    'missing_recipients_of_review' => 'Behörighetsgranskningen ":name" har inga mottagare. Lägg till en mottagare i "access-review.reviews.:name.recipients". Sätt "access-review.reviews.:name.frequency" till null för att stoppa den schemalagda granskningen.',

    'footer' => 'Skickat från :app (:environment) :date.',

    'columns' => [
        'type' => 'Typ',
        'access' => 'Behörighet',
        'user_id' => 'Användar-ID',
        'name' => 'Namn',
        'email' => 'E-post',
        'decision' => 'Beslut',
        'comment' => 'Kommentar',
    ],

    'types' => [
        'role' => 'Roll',
        'permission' => 'Rättighet',
    ],

    'command' => [
        'full_review' => 'Hela granskningen',
        'sent' => 'Skickade ":title" med :count användare.',
        'not_sent' => 'Skickade inte ":title" med :count användare.',
    ],

    'yes' => 'Ja',
    'no' => 'Nej',
    'empty' => '–',

];
