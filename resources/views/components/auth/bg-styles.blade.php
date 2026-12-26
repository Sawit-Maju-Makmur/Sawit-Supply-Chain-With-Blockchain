<style>
    body.sips-auth-bg {
        background-color: #F3F6F4;
        background-image:
            linear-gradient(155deg, rgba(243, 246, 244, 0.56) 0%, rgba(243, 246, 244, 0.34) 48%, rgba(18, 56, 42, 0.28) 100%),
            url('{{ asset('images/auth/auth-bg.jpg') }}'),
            radial-gradient(circle at 12% 14%, rgba(31, 122, 79, 0.09) 0%, transparent 46%),
            radial-gradient(circle at 88% 86%, rgba(18, 56, 42, 0.11) 0%, transparent 50%);
        background-image:
            linear-gradient(155deg, rgba(243, 246, 244, 0.56) 0%, rgba(243, 246, 244, 0.34) 48%, rgba(18, 56, 42, 0.28) 100%),
            -webkit-image-set(
                url('{{ asset('images/auth/auth-bg.webp') }}') type('image/webp'),
                url('{{ asset('images/auth/auth-bg.jpg') }}') type('image/jpeg'),
                url('{{ asset('images/auth/auth-bg.png') }}') type('image/png')
            ),
            radial-gradient(circle at 12% 14%, rgba(31, 122, 79, 0.09) 0%, transparent 46%),
            radial-gradient(circle at 88% 86%, rgba(18, 56, 42, 0.11) 0%, transparent 50%);
        background-image:
            linear-gradient(155deg, rgba(243, 246, 244, 0.56) 0%, rgba(243, 246, 244, 0.34) 48%, rgba(18, 56, 42, 0.28) 100%),
            image-set(
                url('{{ asset('images/auth/auth-bg.webp') }}') type('image/webp'),
                url('{{ asset('images/auth/auth-bg.jpg') }}') type('image/jpeg'),
                url('{{ asset('images/auth/auth-bg.png') }}') type('image/png')
            ),
            radial-gradient(circle at 12% 14%, rgba(31, 122, 79, 0.09) 0%, transparent 46%),
            radial-gradient(circle at 88% 86%, rgba(18, 56, 42, 0.11) 0%, transparent 50%);
        background-size: cover, cover, cover, cover;
        background-position: center, center, center, center;
        background-repeat: no-repeat;
    }

    @media (max-width: 767.98px) {
        body.sips-auth-bg {
            background-image:
                linear-gradient(170deg, rgba(243, 246, 244, 0.60) 0%, rgba(243, 246, 244, 0.40) 52%, rgba(18, 56, 42, 0.26) 100%),
                url('{{ asset('images/auth/auth-bg-mobile.jpg') }}'),
                radial-gradient(circle at 12% 14%, rgba(31, 122, 79, 0.09) 0%, transparent 46%),
                radial-gradient(circle at 88% 86%, rgba(18, 56, 42, 0.11) 0%, transparent 50%);
            background-image:
                linear-gradient(170deg, rgba(243, 246, 244, 0.60) 0%, rgba(243, 246, 244, 0.40) 52%, rgba(18, 56, 42, 0.26) 100%),
                -webkit-image-set(
                    url('{{ asset('images/auth/auth-bg-mobile.webp') }}') type('image/webp'),
                    url('{{ asset('images/auth/auth-bg-mobile.jpg') }}') type('image/jpeg'),
                    url('{{ asset('images/auth/auth-bg.png') }}') type('image/png')
                ),
                radial-gradient(circle at 12% 14%, rgba(31, 122, 79, 0.09) 0%, transparent 46%),
                radial-gradient(circle at 88% 86%, rgba(18, 56, 42, 0.11) 0%, transparent 50%);
            background-image:
                linear-gradient(170deg, rgba(243, 246, 244, 0.60) 0%, rgba(243, 246, 244, 0.40) 52%, rgba(18, 56, 42, 0.26) 100%),
                image-set(
                    url('{{ asset('images/auth/auth-bg-mobile.webp') }}') type('image/webp'),
                    url('{{ asset('images/auth/auth-bg-mobile.jpg') }}') type('image/jpeg'),
                    url('{{ asset('images/auth/auth-bg.png') }}') type('image/png')
                ),
                radial-gradient(circle at 12% 14%, rgba(31, 122, 79, 0.09) 0%, transparent 46%),
                radial-gradient(circle at 88% 86%, rgba(18, 56, 42, 0.11) 0%, transparent 50%);
            background-position: center, center top, center, center;
        }
    }
</style>
