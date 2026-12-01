<svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" {{ $attributes }}>

    <!-- Left T -->
    <path
        d="M35 50 H75
           M55 50 V100"
        stroke="currentColor"
        stroke-width="10"
        stroke-linecap="round"
        fill="none"/>

    <!-- D -->
    <path
        d="M85 50
           V100
           M85 50
           Q125 50 125 75
           Q125 100 85 100"
        stroke="#2563EB"
        stroke-width="10"
        stroke-linecap="round"
        stroke-linejoin="round"
        fill="none"/>

    <!-- Right T -->
    <path
        d="M125 50 H165
           M145 50 V100"
        stroke="currentColor"
        stroke-width="10"
        stroke-linecap="round"
        fill="none"/>

    <!-- Connections -->
    <line
        x1="55"
        y1="115"
        x2="100"
        y2="145"
        stroke="#2563EB"
        stroke-width="5"
        opacity="0.7"/>

    <line
        x1="105"
        y1="115"
        x2="100"
        y2="145"
        stroke="#2563EB"
        stroke-width="5"
        opacity="0.7"/>

    <line
        x1="145"
        y1="115"
        x2="100"
        y2="145"
        stroke="#2563EB"
        stroke-width="5"
        opacity="0.7"/>

    <!-- Central node -->
    <circle
        cx="100"
        cy="150"
        r="12"
        fill="#2563EB"/>

</svg>
