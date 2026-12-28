// Import necessary OpenLayers modules
import Control from 'ol/control/Control'

export default class LayerControl extends Control {
	constructor(map, opt_options) {
		const options = opt_options || {}

		// Create the main control container and toggle button
		const element = document.createElement('div')
		element.className = 'ol-layer-switcher ol-unselectable ol-control'

		const toggleButton = document.createElement('button')
		toggleButton.className = 'btn btn-primary btn-lg'
		toggleButton.innerHTML = '<i class="fa-solid fa-layer-group"/>'
		toggleButton.style.position = 'absolute'
		toggleButton.style.top = '10px'
		toggleButton.style.right = '10px'
		toggleButton.style.width = 'auto'
		toggleButton.style.height = 'auto'
		toggleButton.style.padding = '5px'
		toggleButton.style.textAlign = 'center'
		element.appendChild(toggleButton)

		// Create the popup container for the layer list
		const popup = document.createElement('div')
		popup.className = 'card'
		popup.style.display = 'none'
		popup.style.position = 'absolute'
		popup.style.top = '40px'
		popup.style.right = '10px'
		popup.style.zIndex = '1000'
		popup.style.width = '300px'

		const cardBody = document.createElement('div')
		cardBody.className = 'card-body'

		const layerList = document.createElement('ul')
		layerList.className = 'list-group'
		cardBody.appendChild(layerList)
		popup.appendChild(cardBody)
		element.appendChild(popup)

		// Function to refresh the layer list
		const updateLayerList = () => {
			layerList.innerHTML = '' // Clear current list
			map.getLayers().forEach((layer) => {
				//if (layer instanceof TileLayer) {
				const listItem = document.createElement('li')
				listItem.className = 'list-group-item'

				const checkboxWrapper = document.createElement('div')
				checkboxWrapper.className = 'form-check'

				const checkbox = document.createElement('input')
				checkbox.type = 'checkbox'
				checkbox.className = 'form-check-input'
				checkbox.checked = layer.getVisible()

				const label = document.createElement('label')
				label.className = 'form-check-label'

				// Set layer title as label, if available
				label.innerText = layer.get('title') || 'Unnamed Layer'

				// Toggle layer visibility on checkbox change
				checkbox.onchange = function () {
					layer.setVisible(this.checked)
				}

				checkboxWrapper.appendChild(checkbox)
				checkboxWrapper.appendChild(label)
				listItem.appendChild(checkboxWrapper)
				layerList.appendChild(listItem)
				//}
			})
		}

		// Initialize the layer list
		updateLayerList()

		// Listen for layer additions/removals and update the layer list
		map.getLayers().on('add', updateLayerList)
		map.getLayers().on('remove', updateLayerList)

		// Toggle popup visibility on button click
		toggleButton.onclick = () => {
			popup.style.display = popup.style.display === 'none' ? 'block' : 'none'
		}

		// Initialize the OpenLayers Control with the main container element
		super({
			element: element,
			target: options.target,
		})
	}
}
