<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pago PayPal</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #ffffff;
            font-family: sans-serif;
        }

        #paypal-button-container {
            width: 90%;
            max-width: 400px;
            padding: 20px 0;
            box-sizing: border-box;
        }
        
        /* Ocultar scrollbars */
        ::-webkit-scrollbar { display: none; }
    </style>
</head>
<body>

    <div id="paypal-button-container"></div>

    <script src="https://www.paypal.com/sdk/js?client-id=sb&currency=MXN"></script>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        const totalPagar = urlParams.get('total');
        const flightNum = urlParams.get('flight');

        paypal.Buttons({
            style: {
                layout: 'vertical',
                color:  'gold',
                shape:  'rect',
                label:  'pay',
                height: 45
            },

            createOrder: function(data, actions) {
                return actions.order.create({
                    purchase_units: [{
                        description: `Vuelo AeroFic ${flightNum}`,
                        amount: { value: totalPagar }
                    }]
                });
            },

            onApprove: function(data, actions) {
                return actions.order.capture().then(function(details) {
                    // Exito a la App Android
                    if (typeof Android !== 'undefined') {
                        Android.pagoExitoso(data.orderID, details.payer.name.given_name);
                    }
                });
            },

            onError: function (err) {
                // Comunicar error al Android
                if (typeof Android !== 'undefined') {
                    Android.pagoFallido();
                }
            }
        }).render('#paypal-button-container');
    </script>
</body>
</html>