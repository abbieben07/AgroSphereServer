<!doctype html>
<html>

<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<link href="/favicon.ico" rel="icon" type="image/x-icon" />
	@vite(['resources/ts/app.ts', 'resources/scss/app.scss'])
	@inertiaHead
</head>

<body>
	@inertia
</body>

</html>
