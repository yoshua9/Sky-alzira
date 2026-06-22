<script setup lang="ts">
import { computed } from 'vue'
import { marked } from 'marked'
import DOMPurify from 'dompurify'

const props = defineProps<{ role: 'user' | 'assistant'; text: string }>()

// The copilot (Claude) replies in Markdown; the user types plain text. We only
// render Markdown for assistant messages — rendering the user's own input as
// HTML would be the actual injection vector. marked output is still run through
// DOMPurify before it reaches v-html, since the text originates from an LLM.
const renderedHtml = computed(() =>
  DOMPurify.sanitize(marked.parse(props.text, { gfm: true, breaks: true }) as string),
)
</script>

<template>
  <div
    class="max-w-[90%] rounded-lg px-3 py-2 text-sm"
    :class="role === 'user' ? 'ml-auto whitespace-pre-wrap bg-accent text-white' : 'bg-panel text-ink'"
  >
    <span v-if="role === 'user'">{{ text }}</span>
    <div v-else class="markdown" v-html="renderedHtml" />
  </div>
</template>

<style scoped>
/* Minimal Markdown styling — scoped to the assistant bubble. Kept hand-rolled
   instead of pulling in @tailwindcss/typography for a handful of element types
   the copilot actually emits (paragraphs, lists, bold, links, code). */
.markdown :deep(> *:first-child) {
  margin-top: 0;
}
.markdown :deep(> *:last-child) {
  margin-bottom: 0;
}
.markdown :deep(p) {
  margin: 0.5em 0;
}
.markdown :deep(ul),
.markdown :deep(ol) {
  margin: 0.5em 0;
  padding-left: 1.25em;
}
.markdown :deep(ul) {
  list-style: disc;
}
.markdown :deep(ol) {
  list-style: decimal;
}
.markdown :deep(li) {
  margin: 0.2em 0;
}
.markdown :deep(strong) {
  font-weight: 600;
}
.markdown :deep(em) {
  font-style: italic;
}
.markdown :deep(a) {
  color: var(--color-accent, #2563eb);
  text-decoration: underline;
}
.markdown :deep(code) {
  border-radius: 0.25rem;
  background: rgba(0, 0, 0, 0.06);
  padding: 0.1em 0.35em;
  font-size: 0.85em;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}
.markdown :deep(pre) {
  margin: 0.5em 0;
  overflow-x: auto;
  border-radius: 0.4rem;
  background: rgba(0, 0, 0, 0.06);
  padding: 0.6em 0.75em;
}
.markdown :deep(pre code) {
  background: transparent;
  padding: 0;
}
.markdown :deep(h1),
.markdown :deep(h2),
.markdown :deep(h3) {
  margin: 0.6em 0 0.3em;
  font-weight: 600;
  line-height: 1.3;
}
.markdown :deep(h1) {
  font-size: 1.15em;
}
.markdown :deep(h2) {
  font-size: 1.1em;
}
.markdown :deep(h3) {
  font-size: 1em;
}
.markdown :deep(table) {
  border-collapse: separate;
  font-size: 0.85em;

  @media screen and (max-device-width: 760px) {
    font-size: 0.70em;
  }
}
.markdown :deep(th),
.markdown :deep(td) {
  text-align: left;
  padding: 0.25em;
}
</style>
