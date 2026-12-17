# ToDo (`todo`)

Split what you have to do into lists, give each todo a due date and a priority, and mark it done when it is finished.

- Actor: the user. One person uses it, and there is no login.
- ALPS: [alps.json](alps.json) / Kata: [kata.md](kata.md)

## User stories

- As a user, I want to split my todos into lists, so that work and personal todos do not get mixed.
  - Rule: Two lists cannot have the same name.
  - Rule: A list name is at most 50 characters.
- As a user, I want to write down a todo with a due date and a priority, so that I start it on time.
  - Rule: The title is required. The note and the due date are optional. The title and the note are at most 50 characters.
  - Rule: The priority is one of low, normal and high, and it is normal if you do not choose one.
  - Rule: The due date is a date without a time. A date in the past can be a due date.
  - Rule: A new todo starts as not done.
- As a user, I want to see the todos that are not done first, so that I can pick what to do next right away.
  - Rule: Todos that are not done come before todos that are done.
  - Rule: Within each side, todos are ordered by the nearest due date, and todos without a due date come last. The priority is not used for the order.
  - Rule: A page shows at most 20 todos, and the rest go to the next page.
- As a user, I want to change a todo later, so that I can follow a change of plan.
  - Rule: A field you did not change stays as it was.
  - Rule: The due date and the note can be removed by emptying them.
- As a user, I want to mark a todo as done, so that I can see how far I have come.
  - Rule: Marking a todo keeps the date and time it was completed. Times are shown in Japan time (Asia/Tokyo), to the minute.
  - Rule: Marking a todo that is already marked does not change the completion time.
- As a user, I want to unmark a todo I marked by mistake, so that my progress stays correct.
  - Rule: Unmarking a todo also clears the completion time.
- As a user, I want to clear out todos I no longer need and todos that are done, so that the list stays short.
  - Rule: A todo can be deleted one at a time.
  - Rule: Clearing in bulk removes only the done todos of the open list. Other lists and todos that are not done stay.
  - Rule: A deleted todo cannot be restored.
- As a user, I want to rename a list, so that it fits how I split things now.
  - Rule: A list cannot be renamed to the name of another list. It can keep its current name.
- As a user, I want to delete a list I no longer need, so that the list of lists stays short.
  - Rule: Deleting a list deletes the todos in it too.
  - Rule: A deleted list cannot be restored.

## Out of scope

- Login, and keeping todos apart per user (one person uses it).
- Sharing lists or todos with other people.
- Reordering by hand (the order is decided by completion and due date).
- Repeating todos.
- Reminders when a due date comes near.
- Searching todos.
- Restoring what was deleted.
