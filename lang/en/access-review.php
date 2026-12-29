<?php

return [

    'title' => 'Access review :period: :app',

    'summary' => '{0} This review has no users.|{1} This review has :count user. Review the access of this user.|[2,*] This review has :count users. Review the access of each user.',

    'partial' => 'This review has only the roles that you review.',

    'steps' => [
        'needed' => 'Does the person still need access? Look for people who left or changed jobs.',
        'correct' => 'Is each role correct? Give the lowest access that the person needs.',
        'remove' => 'Remove the access that is not correct.',
        'record' => 'Write each decision in the attached file. Keep the file as a record of the review.',
    ],

    'action' => 'Manage users',

    'heading' => ':name (:count)',
    'unlisted_roles' => 'The attached file shows the users of these roles: :roles.',
    'empty_roles' => 'No users have these roles: :roles.',

    'direct_permissions' => 'Permissions given directly to a user',

    'unknown_roles' => 'These roles are in the configuration, but they do not exist: :roles. Correct the configuration.',
    'hidden_users' => '{1} :count more user has a role or a permission, but is not in this review. The application leaves this user out, for example because the user is inactive. Make sure that the user cannot sign in.|[2,*] :count more users have a role or a permission, but are not in this review. The application leaves these users out, for example because they are inactive. Make sure that they cannot sign in.',
    'deleted_users' => '{1} :count deleted user still has a role or a permission. The user is not in this review.|[2,*] :count deleted users still have a role or a permission. The users are not in this review.',
    'excluded_roles' => 'This review does not include these roles: :roles.',
    'missing_recipients' => 'The access review has no recipients. Set ACCESS_REVIEW_MAIL_TO, or add a recipient to "access-review.recipients". To stop the scheduled review, set "access-review.frequency" to null.',
    'missing_recipients_of_review' => 'The access review ":name" has no recipients. Add a recipient to "access-review.reviews.:name.recipients". To stop the scheduled review, set "access-review.reviews.:name.frequency" to null.',

    'footer' => 'Sent from :app (:environment) on :date.',

    'columns' => [
        'type' => 'Type',
        'access' => 'Access',
        'user_id' => 'User ID',
        'name' => 'Name',
        'email' => 'E-mail',
        'decision' => 'Decision',
        'comment' => 'Comment',
    ],

    'types' => [
        'role' => 'Role',
        'permission' => 'Permission',
    ],

    'command' => [
        'full_review' => 'Full review',
        'sent' => '{1} Sent ":title" with :count user.|[0,*] Sent ":title" with :count users.',
        'not_sent' => '{1} Did not send ":title" with :count user.|[0,*] Did not send ":title" with :count users.',
    ],

    'yes' => 'Yes',
    'no' => 'No',
    'empty' => '–',

];
