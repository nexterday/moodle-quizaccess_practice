# For developers of question types

The practice run knows the question types of Moodle. Others can bring one sample question. It is then practised like all the rest.

In `db/hooks.php` of the question type:

```php
$callbacks = [
    [
        'hook' => \quizaccess_practice\hook\collect_samples::class,
        'callback' => \qtype_example\hook_callbacks::class . '::add_sample',
    ],
];
```

And the callback:

```php
public static function add_sample(\quizaccess_practice\hook\collect_samples $hook): void {
    $hook->add(
        'example',
        file_get_contents(__DIR__ . '/../samples/practice.xml'),
        get_string('practicetask', 'qtype_example', null, $hook->lang),
    );
}
```

| Value | What it is |
|:--|:--|
| First | The question type without `qtype_` |
| Second | Moodle XML with exactly one question of that type. Pictures are inside of it, as in an export |
| Third | One short sentence as plain text: what to do. Without it the task is "Answer this question." |

- `$hook->lang` is the language of the person. Each language gets a question of its own.
- The question is written again when the XML changes.
- Nobody has to install the practice run for this. Without it the hook is never called.
- Choose something harmless that everybody can answer in a few seconds.
