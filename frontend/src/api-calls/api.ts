export class api {
    test = async ({
        email,
    }) => {
        const response = await fetch("https://example.org/post", {
            body: JSON.stringify({ email: email }),
        });

        if (response.ok) {
            const json = await response.json();

            return {
                success: true,
                data: json,
            };
        }
    }
}