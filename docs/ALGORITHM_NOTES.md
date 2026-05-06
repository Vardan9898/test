# Task 2 — algorithms considered

Goal: on a page with a `<select name="type_val">` (values `1..5`), show
only the fields whose `name` attribute contains the selected value as a
substring. Deliverable is a standalone JS file or a console snippet.

## Chosen approach

Vanilla JS, IIFE, direct `document.querySelectorAll('[name]')`, cache the
`(element, label-wrapper <p>)` pairs once at init, substring check via
`String.prototype.indexOf` (or `.includes`), toggle visibility through
the `hidden` property.

Init is `O(N)`, each `change` is `O(N)` with N around 13. We don't build
an extra `value → elements` map: for five options and 13 target elements
that's premature optimisation that only adds the risk of going stale
against the DOM.

We hide the closest `<p>`, not the input/button itself, because the
field label lives in the same `<p>` and would otherwise dangle without
its control.

`hidden` is preferred over `style.display = 'none'`: semantic, doesn't
litter inline styles, and unsetting it is a single property assignment.

## Considered and rejected

### 1. CSS-only via a dynamically inserted `<style>` and `[name*="X"]`
We still need JS to react to `change`, and the style would have to be
rewritten on every selection (`[name="type_val"], [name*="3"] { ... }`).
Larger values need escaping, the head gets polluted, debugging is
trickier. No real win.

### 2. jQuery (jQuery 1.8.3 is already on the page)
`$('[name]').not('[name="type_val"]').filter(...).hide()` — three lines,
but jQuery 1.8.3 is from 2012 and the snippet should also work on pages
without jQuery (the brief says "a file to include or a console snippet").
Pulling in a runtime dependency that vanilla can replace in fourteen
lines is a smell at senior level.

### 3. Pre-built `Map<value, Element[]>` at init
For 5 values × 13 elements that's an extra pass and an extra structure
in memory just to save ~13 checks per `change`. With a user-driven
event measured in hundreds of milliseconds that's invisible. Worth it
only if N grew into the thousands or the filter ran on every keypress.

### 4. `MutationObserver`
Only justified when fields can appear or disappear at runtime. The
page is static, so this would just add machinery without payoff.

### 5. React / Vue / any reactive framework
Overkill for a 13-element static page; the brief explicitly says "a
console snippet". Excluded.

### 6. Event delegation on `document`
We have a single event source (`select`); delegation buys nothing here.
It would matter with many dynamic targets, not here.

## Note on the page semantics

There's a small trap in the button names: the visible label of
`button_88` is "4" while its `name` is `button_88`, and the visible
label of `button_28` is "2" while its `name` is `button_28`. The
filter matches on `name`, not on visible text, so picking `4` shows
only `input_4` and nothing else. That matches the letter of the brief
("only fields whose `name` attribute contains the value") and is not
a bug.
