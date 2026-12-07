# Group sign-up (mod_groupsignup)

A Moodle activity that sorts students into several independent sets of groups in one step.

Each **grouping** you pick becomes one required question, and its **groups** are the answers.
For example, with three groupings:

| Grouping (question) | Groups (answers) |
|---|---|
| Teachers | Teacher: Smith, Teacher: Jones |
| Periods | Period 1 … Period 5 |
| Sections | Chem A, Chem B |

a student answers all three on one form and is added to exactly one group of each grouping.
Changing an answer moves them within that grouping only; their other groups are left alone.

Because the groups stay independent, teachers can combine them where Moodle allows it, for example
on the Participants page (Groups filter, match **All**: "Period 2" + "Chem B"), and use a single
set elsewhere, such as group calendar events for "Chem B" only.

## Features

- One form, one required dropdown per grouping, in the order chosen in the settings.
- Optional lock: answers can be final after the first complete sign-up (teachers can still move
  students on the Groups page).
- Completion rule "Answer every question". It stays correct when a teacher changes groups by hand.
- Teacher overview: students per group, and a list of who has not signed up yet.
- Students' answers: one table of every student's answers, with **Change** to set a student's answers as
  a teacher (any group, even a full one; works when answers are locked or the sign-up is closed; a question
  can be set back to "Not answered"). Capability `mod/groupsignup:editanswers` (editing teachers, managers).
- Backup/restore and duplication: groupings are remapped to the restored course.
- No personal data of its own: answers are ordinary course group memberships.
- English and Spanish (es, es_mx) strings.

## Requirements

Moodle 5.2 or 5.3.

## Set-up

1. On the course Groups page, create the groups, then one grouping per question holding its groups.
2. Add a **Group sign-up** activity and choose the groupings.
3. Optionally enable completion and restrict the rest of the course until it is complete.

## License

GNU GPL v3 or later.
