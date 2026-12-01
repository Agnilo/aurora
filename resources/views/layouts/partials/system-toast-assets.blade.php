<template id="aurora-toast-icon-activity"><x-lucide-check-check aria-hidden="true" /></template>
<template id="aurora-toast-icon-confirmation"><x-lucide-circle-check aria-hidden="true" /></template>
<template id="aurora-toast-icon-xp"><x-lucide-zap aria-hidden="true" /></template>
<template id="aurora-toast-icon-coins"><x-lucide-badge-cent aria-hidden="true" /></template>
<template id="aurora-toast-icon-level"><x-lucide-star aria-hidden="true" /></template>
<template id="aurora-toast-icon-badge"><x-lucide-award aria-hidden="true" /></template>
<template id="aurora-toast-icon-goal"><x-lucide-target aria-hidden="true" /></template>
<template id="aurora-toast-icon-milestone"><x-lucide-flag aria-hidden="true" /></template>
<template id="aurora-toast-icon-error"><x-lucide-circle-alert aria-hidden="true" /></template>
<template id="aurora-toast-icon-info"><x-lucide-info aria-hidden="true" /></template>
<template id="aurora-toast-icon-close"><x-lucide-x aria-hidden="true" /></template>
<meta name="aurora-validation"
    content="{{ json_encode(app(\App\Services\ValidationLocalization::class)->browser(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) }}">